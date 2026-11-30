<?php

use App\Models\Guardian;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\User;
use App\Services\Messaging\ConversationService;
use App\Services\Push\PushService;
use App\Services\SchoolManagement\PromotionService;
use App\Services\SchoolManagement\StudentService;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

/*
| A phone keeps every FCM topic it subscribed to until it unsubscribes itself, so a former guardian (or a
| modified app) would keep getting a child's alerts. Revoking access renames the private topics instead;
| the family's phones pick up the new names from the portal API.
*/

/** The child topics the app gets from /me when signed in as this guardian, keyed by student id. */
function appPushTopics(Guardian $guardian): array
{
    Sanctum::actingAs($guardian->fresh(), ['portal']);

    return collect(test()->getJson('/api/v1/me')->assertOk()->json('data.children'))->pluck('push_topic', 'id')->all();
}

/** The message topic the app gets from /portal/overview when signed in as this staff member. */
function staffAppTopic(User $user): string
{
    Sanctum::actingAs($user->fresh(), ['portal']);

    return test()->getJson('/api/v1/portal/overview')->assertOk()->json('data.staff_push_topic');
}

beforeEach(function () {
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->sibling = makeStudent('Gita', $this->s['g5b'], $this->s['year'], 1);
    $this->parents = [
        ['name' => 'Ram Testkumar', 'phone' => '9811111111', 'relation' => 'father', 'is_primary' => true],
        ['name' => 'Maya Testkumar', 'phone' => '9822222222', 'relation' => 'mother'],
    ];
    app(StudentService::class)->syncGuardians($this->child, $this->parents);
    app(StudentService::class)->syncGuardians($this->sibling, $this->parents);
    $this->father = Guardian::where('phone', '9811111111')->firstOrFail();
    $this->mother = Guardian::where('phone', '9822222222')->firstOrFail();
    $this->topicOf = fn (Student $student) => PushService::studentTopic($student->fresh());
});

it('keeps the topic names phones already subscribe to while nothing has been revoked', function () {
    $legacy = 'school-'.$this->school->id.'-student-'.$this->child->id.'-'
        .substr(hash_hmac('sha256', 'student-topic|'.$this->school->id.'|'.$this->child->id, (string) config('app.key')), 0, 20);

    expect(appPushTopics($this->mother)[$this->child->id])->toBe($legacy);
});

it('gives the child a new topic when a guardian is unlinked, and the remaining guardian gets it from the app', function () {
    $before = appPushTopics($this->mother)[$this->child->id];

    app(StudentService::class)->syncGuardians($this->child, [$this->parents[1]]);

    $after = appPushTopics($this->mother)[$this->child->id];
    expect($after)->not->toBe($before)
        ->and($after)->toBe(($this->topicOf)($this->child))
        ->and(($this->topicOf)($this->sibling))->toBe(appPushTopics($this->mother)[$this->sibling->id]); // still linked there
});

it('keeps the child\'s topic when the guardians are saved without removing anyone', function () {
    $before = ($this->topicOf)($this->child);

    app(StudentService::class)->syncGuardians($this->child, [[...$this->parents[0], 'name' => 'Ram K. Testkumar'], $this->parents[1]]);

    expect(($this->topicOf)($this->child))->toBe($before);
});

it('renames a parent\'s own topic and their children\'s when the school resets or removes their app PIN', function (string $method) {
    $this->father->forceFill(['app_pin' => Hash::make('246810'), 'app_pin_set_at' => now()])->save();
    $child = ($this->topicOf)($this->child);
    $sibling = ($this->topicOf)($this->sibling);
    $messages = ConversationService::guardianTopic($this->father->fresh());

    $this->actingAs(schoolAdmin())->{$method}(route($method === 'post' ? 'admin.guardians.app-pin' : 'admin.guardians.app-pin.destroy', [$this->child, $this->father]))
        ->assertRedirect(route('admin.students.show', $this->child));

    expect(($this->topicOf)($this->child))->not->toBe($child)
        ->and(($this->topicOf)($this->sibling))->not->toBe($sibling)
        ->and(ConversationService::guardianTopic($this->father->fresh()))->not->toBe($messages);
})->with(['reset' => 'post', 'remove' => 'delete']);

it('keeps the family\'s topics when a parent is given their first app PIN', function () {
    $before = ($this->topicOf)($this->child);

    $this->actingAs(schoolAdmin())->post(route('admin.guardians.app-pin', [$this->child, $this->father]))->assertRedirect();

    expect(($this->topicOf)($this->child))->toBe($before);
});

it('renames the student\'s topic when the school resets or removes the student\'s own app PIN', function (string $method) {
    $this->child->forceFill(['app_pin' => Hash::make('135790'), 'app_pin_set_at' => now()])->save();
    $before = ($this->topicOf)($this->child);
    $sibling = ($this->topicOf)($this->sibling);

    $this->actingAs(schoolAdmin())->{$method}(route($method === 'post' ? 'admin.students.app-pin' : 'admin.students.app-pin.destroy', $this->child))
        ->assertRedirect(route('admin.students.show', $this->child));

    expect(($this->topicOf)($this->child))->not->toBe($before)
        ->and(($this->topicOf)($this->sibling))->toBe($sibling); // other children untouched
})->with(['reset' => 'post', 'remove' => 'delete']);

it('renames the student\'s topic when the student leaves', function () {
    $before = ($this->topicOf)($this->child);

    app(StudentService::class)->update($this->child, ['status' => 'left']);

    expect(($this->topicOf)($this->child))->not->toBe($before);
});

it('renames the topics of students who graduate', function () {
    $before = ($this->topicOf)($this->child);

    app(PromotionService::class)->promote($this->s['year'], $this->s['g5'], $this->s['g5a'], $this->s['next'], null);

    expect($this->child->fresh()->status->value)->toBe('graduated')
        ->and(($this->topicOf)($this->child))->not->toBe($before);
});

describe('staff', function () {
    beforeEach(function () {
        $this->teacherUser = teacher(['name' => 'Gita Miss', 'email' => 'gita@school.test']);
        $this->staffRecord = StaffMember::create(['name' => 'Gita Miss', 'user_id' => $this->teacherUser->id, 'status' => 'active']);
    });

    it('keeps the topic name staff phones already subscribe to while nothing has changed', function () {
        $legacy = 'school-'.$this->school->id.'-user-'.$this->teacherUser->id.'-'
            .substr(hash_hmac('sha256', 'user-topic|'.$this->school->id.'|'.$this->teacherUser->id, (string) config('app.key')), 0, 20);

        expect(staffAppTopic($this->teacherUser))->toBe($legacy);
    });

    it('renames a staff member\'s topic when an admin switches them off or changes their role', function (array $change) {
        $before = ConversationService::userTopic($this->teacherUser->fresh());

        $this->actingAs(schoolAdmin())->put(route('admin.users.update', $this->teacherUser), [
            'name' => 'Gita Miss', 'email' => 'gita@school.test', 'role' => 'teacher', 'is_active' => 1, ...$change,
        ])->assertRedirect(route('admin.users.index'));

        expect(ConversationService::userTopic($this->teacherUser->fresh()))->not->toBe($before);
    })->with([
        'switched off' => [['is_active' => 0]],
        'new role' => [['role' => 'accountant']],
    ]);

    it('keeps a staff member\'s topic when only their name is corrected', function () {
        $before = staffAppTopic($this->teacherUser);

        $this->actingAs(schoolAdmin())->put(route('admin.users.update', $this->teacherUser), [
            'name' => 'Gita Sharma', 'email' => 'gita@school.test', 'role' => 'teacher', 'is_active' => 1,
        ])->assertRedirect(route('admin.users.index'));

        expect(staffAppTopic($this->teacherUser))->toBe($before);
    });

    it('renames a staff member\'s topic when their staff record says they left', function () {
        $before = ConversationService::userTopic($this->teacherUser->fresh());

        $this->actingAs(schoolAdmin())->put(route('admin.staff.update', $this->staffRecord), [
            'name' => 'Gita Miss', 'status' => 'left', 'login' => 'existing', 'user_id' => $this->teacherUser->id,
        ])->assertRedirect(route('admin.staff.index'));

        expect(ConversationService::userTopic($this->teacherUser->fresh()))->not->toBe($before);
    });

    it('renames a staff member\'s topic when their staff record is deleted', function () {
        $before = ConversationService::userTopic($this->teacherUser->fresh());

        $this->actingAs(schoolAdmin())->delete(route('admin.staff.destroy', $this->staffRecord))->assertRedirect(route('admin.staff.index'));

        expect(ConversationService::userTopic($this->teacherUser->fresh()))->not->toBe($before);
    });
});
