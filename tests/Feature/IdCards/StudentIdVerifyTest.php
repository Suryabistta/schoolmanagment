<?php

use App\Enums\StudentStatus;
use App\Models\Guardian;
use App\Models\SchoolDomain;
use App\Models\StaffMember;
use App\Models\StudentOutpass;
use App\Services\IdCards\StaffIdLink;
use App\Services\IdCards\StudentIdLink;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 7, ['blood_group' => 'B+', 'name_np' => 'सीता']);
    $this->link = app(StudentIdLink::class)->url($this->child->currentEnrollment);
});

it('shows a valid student when the card QR is scanned', function () {
    $this->get($this->link)->assertOk()
        ->assertSee('Valid student · 2083')
        ->assertSee($this->child->fullName())
        ->assertSee('Grade 5 – A')
        ->assertSee('Test School')
        ->assertSee('noindex', false);
});

it('does not show the admission number, which is the student\'s app sign-in', function () {
    $this->get($this->link)->assertOk()->assertDontSee($this->child->admission_no);
});

it('flags an edited or made-up code as not a school ID', function () {
    $other = makeStudent('Mina', $this->s['g5b'], $this->s['year'], 1);
    $forged = str_replace('/'.$this->child->currentEnrollment->id.'?', '/'.$other->currentEnrollment->id.'?', $this->link);

    $this->get($forged)->assertOk()->assertSee('Not a valid school ID')->assertDontSee('Mina');
    $this->get(route('verify.student', $this->child->currentEnrollment))->assertSee('Not a valid school ID');
});

it('stops verifying once the student has left', function () {
    $this->child->update(['status' => StudentStatus::Left]);

    $this->get($this->link)->assertOk()->assertSee('Not a current student')->assertDontSee('Valid student');
});

it('tells the guard whether the student has a gate pass today, without its reason or who collects them', function () {
    $this->travelTo(today()->setTime(9, 0));
    StudentOutpass::create(['student_id' => $this->child->id, 'pass_type' => 'medical', 'reason' => 'Dentist appointment',
        'departure_at' => now(), 'expected_return_at' => today()->setTime(12, 30), 'guardian_name' => 'Ram Testkumar', 'status' => 'approved', 'approved_by' => schoolAdmin()->id]);

    $this->get($this->link)->assertOk()
        ->assertSee('Gate pass today: yes, until 12:30 PM')
        ->assertDontSee('Dentist appointment')
        ->assertDontSee('Ram Testkumar');
});

it('says there is no gate pass today when the student has none in play', function () {
    StudentOutpass::create(['student_id' => $this->child->id, 'pass_type' => 'day_outpass', 'reason' => 'Family visit',
        'departure_at' => now()->subHours(2), 'expected_return_at' => now()->subHour(), 'actual_return_at' => now()->subHour(), 'status' => 'returned']);

    $this->get($this->link)->assertOk()->assertSee('Gate pass today: no');
});

it('gives parents the digital ID card for their own child only', function () {
    $stranger = makeStudent('Hari', $this->s['g5b'], $this->s['year'], 2);
    $guardian = Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9811111111']);
    $guardian->forceFill(['app_pin' => Hash::make('246810')])->save();
    $this->child->guardians()->attach($guardian->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->child->school_id]);
    Sanctum::actingAs($guardian, ['portal']);

    $card = $this->getJson('/api/v1/portal/id-card?student='.$this->child->id)->assertOk()->json('data');
    expect($card)->toMatchArray(['name' => $this->child->fullName(), 'roll_no' => 7, 'blood_group' => 'B+', 'guardian_phone' => '9811111111'])
        ->and($card['qr_url'])->toContain('/verify/student/');
    $this->get($card['qr_url'])->assertSee('Valid student');

    $this->getJson('/api/v1/portal/id-card?student='.$stranger->id)->assertForbidden();
});

it('prints the signed verify link in the card QR instead of personal details', function () {
    $this->actingAs(schoolAdmin())
        ->get(route('admin.students.id-cards', ['year' => $this->s['year']->id, 'class' => $this->s['g5']->id, 'section' => $this->s['g5a']->id]))
        ->assertOk()->assertSee('<svg', false);
    $this->actingAs(schoolAdmin())->get(route('admin.students.id-card', $this->child))->assertOk()->assertSee('<svg', false);
});

it('verifies staff ID cards by signed link without exposing their phone', function () {
    $staff = StaffMember::create(['name' => 'Narayan Pradhan', 'designation' => 'Maths Teacher', 'phone' => '9851000001', 'status' => 'active']);
    $link = app(StaffIdLink::class)->url($staff);

    $this->get($link)->assertOk()->assertSee('Current staff member')->assertSee('Narayan Pradhan')->assertDontSee('9851000001');
    $this->get(route('verify.staff', $staff))->assertSee('Not a valid school ID');

    $staff->update(['status' => 'on_leave']);
    $this->get($link)->assertSee('Not currently working here')->assertDontSee('On leave'); // not why

    $this->actingAs(schoolAdmin())->get(route('admin.staff.id-cards'))->assertOk()->assertDontSee('"phone":', false);
});

it('shows the same not-valid page for every card that does not check out, so ids cannot be probed', function (string $url) {
    $this->get($url)->assertOk()->assertSee('Not a valid school ID')->assertDontSee('Sita');
})->with([
    'unsigned, existing id' => fn () => route('verify.student', $this->child->currentEnrollment),
    'unsigned, unknown id' => fn () => route('verify.student', 999999),
    'signed, unknown id' => fn () => public_url(URL::signedRoute('verify.student', ['enrollment' => 999999], absolute: false)),
    'edited signature' => fn () => $this->link.'0',
    'student record removed' => function () {
        $this->child->delete();

        return $this->link;
    },
]);

it('keeps a card verifying after the school moves to its own domain', function (string $printed) {
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'test-school.edu.np', 'verified_at' => now(), 'is_primary' => true]);
    $moved = str_replace('//test.localhost/', '//test-school.edu.np/', $printed);

    $this->get($printed)->assertMovedPermanently()->assertRedirect($moved);
    $this->get($moved)->assertOk()->assertSee('Valid student')->assertSee('Sita');
})->with([
    'card signed by path' => fn () => $this->link,
    // Cards printed before links were signed by path carry a signature over the full subdomain URL.
    'card printed before path signing' => fn () => URL::signedRoute('verify.student', ['enrollment' => $this->child->currentEnrollment->id]),
]);

it('does not verify a card on another school\'s host', function (string $printed) {
    $this->makeSchool('everest');

    $this->get(str_replace('//test.localhost/', '//everest.localhost/', $printed))
        ->assertOk()->assertSee('Not a valid school ID')->assertDontSee('Sita');
})->with([
    'card signed by path' => fn () => $this->link,
    'card printed before path signing' => fn () => URL::signedRoute('verify.student', ['enrollment' => $this->child->currentEnrollment->id]),
]);

it('keeps the card valid when the guard switches the page to Nepali', function () {
    $this->get($this->link.'&lang=ne')->assertOk()->assertSee('मान्य विद्यार्थी · 2083');
});
