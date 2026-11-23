<?php

use App\Enums\StudentStatus;
use App\Models\Guardian;
use App\Models\StaffMember;
use App\Models\StudentOutpass;
use App\Services\IdCards\StaffIdLink;
use App\Services\IdCards\StudentIdLink;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 7, ['blood_group' => 'B+', 'name_np' => 'सीता']);
    $this->link = app(StudentIdLink::class)->url($this->child->currentEnrollment);
});

it('shows a valid student when the card QR is scanned', function () {
    $this->get($this->link)->assertOk()
        ->assertSee('Valid student')
        ->assertSee($this->child->fullName())
        ->assertSee($this->child->admission_no)
        ->assertSee('noindex', false);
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

it('shows today\'s approved gate pass to the guard', function () {
    StudentOutpass::create(['student_id' => $this->child->id, 'pass_type' => 'day_outpass', 'reason' => 'Dentist appointment',
        'departure_at' => now(), 'expected_return_at' => now()->addHours(3), 'guardian_name' => 'Ram Testkumar', 'status' => 'approved', 'approved_by' => schoolAdmin()->id]);

    $this->get($this->link)->assertSee('Gate pass today')->assertSee('Dentist appointment')->assertSee('Ram Testkumar');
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

    $staff->update(['status' => 'left']);
    $this->get($link)->assertSee('Not currently working here');

    $this->actingAs(schoolAdmin())->get(route('admin.staff.id-cards'))->assertOk()->assertDontSee('"phone":', false);
});
