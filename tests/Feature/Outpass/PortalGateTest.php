<?php

use App\Models\StaffMember;
use App\Models\StudentOutpass;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->mine = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    $this->other = makeStudent('Mina', $this->s['g5b'], $this->s['year']);
    $this->user = teacher();
    $staff = StaffMember::create(['name' => 'T', 'user_id' => $this->user->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
    $base = ['pass_type' => 'medical', 'reason' => 'Doctor', 'departure_at' => now(), 'expected_return_at' => now()->addHours(2), 'status' => 'approved', 'approved_by' => schoolAdmin()->id];
    $this->pass = StudentOutpass::create([...$base, 'student_id' => $this->mine->id]);
    $this->theirs = StudentOutpass::create([...$base, 'student_id' => $this->other->id]);
    StudentOutpass::create([...$base, 'student_id' => $this->mine->id, 'departure_at' => now()->addDays(3), 'expected_return_at' => now()->addDays(3)]); // not today
});

it('walks a pass through the gate: left, then returned, never skipping or repeating', function () {
    Sanctum::actingAs($this->user, ['portal']);

    $list = $this->getJson('/api/v1/portal/gate')->assertOk()->json('data');
    expect($list)->toHaveCount(1)->and($list[0])->toMatchArray(['student' => $this->mine->fullName(), 'status' => 'approved']);

    $this->postJson("/api/v1/portal/gate/{$this->pass->id}", ['to' => 'returned'])->assertStatus(422); // can't come back before leaving
    $this->postJson("/api/v1/portal/gate/{$this->pass->id}", ['to' => 'departed'])->assertOk()->assertJsonPath('data.status', 'departed');
    $this->postJson("/api/v1/portal/gate/{$this->pass->id}", ['to' => 'departed'])->assertStatus(422);
    $this->postJson("/api/v1/portal/gate/{$this->pass->id}", ['to' => 'returned'])->assertOk()->assertJsonPath('data.status', 'returned');

    expect($this->pass->fresh()->actual_return_at)->not->toBeNull()
        ->and($this->getJson('/api/v1/portal/gate')->json('data'))->toBe([]); // done for today
});

it('keeps teachers to their own students and parents out', function () {
    Sanctum::actingAs($this->user, ['portal']);
    $this->postJson("/api/v1/portal/gate/{$this->theirs->id}", ['to' => 'departed'])->assertForbidden();

    Sanctum::actingAs(schoolAdmin(), ['portal']);
    expect($this->getJson('/api/v1/portal/gate')->json('data'))->toHaveCount(2);

    Sanctum::actingAs($this->mine, ['portal']);
    $this->getJson('/api/v1/portal/gate')->assertForbidden();
});

it('does not apply a gate step twice when another phone took it first', function () {
    Sanctum::actingAs($this->user, ['portal']);
    $this->pass->update(['status' => 'departed']);
    $returnedAt = now()->subMinutes(5)->startOfSecond();
    // Another phone marks the return right after this request loaded the pass.
    $raced = false;
    StudentOutpass::retrieved(function (StudentOutpass $outpass) use (&$raced, $returnedAt) {
        if (! $raced && $outpass->is($this->pass)) {
            $raced = true;
            StudentOutpass::whereKey($outpass->id)->update(['status' => 'returned', 'actual_return_at' => $returnedAt]);
        }
    });

    $this->postJson("/api/v1/portal/gate/{$this->pass->id}", ['to' => 'returned'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'This pass has already moved on.');

    expect($this->pass->fresh()->actual_return_at->equalTo($returnedAt))->toBeTrue();
});
