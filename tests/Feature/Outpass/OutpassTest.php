<?php

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\Student;
use App\Models\StudentOutpass;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->s = schoolStructure();
});

it('blocks access when outpass module is disabled', function () {
    app(ModuleManager::class)->override(current_school(), 'outpass', false);
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.outpass.index'))->assertNotFound();
});

it('allows admin to issue a student gate outpass', function () {
    $this->actingAs(schoolAdmin());

    $student = Student::create([
        'admission_no' => 'ADM-990',
        'first_name' => 'Pradeep',
        'last_name' => 'Karki',
        'gender' => Gender::Male,
        'status' => StudentStatus::Active,
        'admitted_on' => '2026-04-14',
    ]);

    $this->get(route('admin.outpass.create'))
        ->assertOk()
        ->assertSee('Issue Student Gate Pass');

    $this->post(route('admin.outpass.store'), [
        'student_id' => $student->id,
        'pass_type' => 'medical',
        'reason' => 'Dental checkup at clinic',
        'departure_at' => now()->format('Y-m-d H:i'),
        'expected_return_at' => now()->addHours(3)->format('Y-m-d H:i'),
        'guardian_name' => 'Dipak Karki',
        'guardian_phone' => '9841555555',
    ])->assertRedirect(route('admin.outpass.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('student_outpasses', [
        'student_id' => $student->id,
        'pass_type' => 'medical',
        'reason' => 'Dental checkup at clinic',
        'status' => 'approved',
    ]);
});

it('tracks gate exit and return', function () {
    $this->actingAs(schoolAdmin());

    $student = Student::create([
        'admission_no' => 'ADM-991',
        'first_name' => 'Binod',
        'last_name' => 'Chaudhary',
        'gender' => Gender::Male,
        'status' => StudentStatus::Active,
        'admitted_on' => '2026-04-14',
    ]);

    $outpass = StudentOutpass::create([
        'student_id' => $student->id,
        'pass_type' => 'day_outpass',
        'reason' => 'Family visit',
        'departure_at' => now(),
        'expected_return_at' => now()->addHours(2),
        'status' => 'approved',
    ]);

    // Mark departed
    $this->post(route('admin.outpass.depart', $outpass))
        ->assertRedirect()
        ->assertSessionHas('status');

    expect($outpass->fresh()->status)->toBe('departed');

    // Mark returned
    $this->post(route('admin.outpass.return', $outpass))
        ->assertRedirect()
        ->assertSessionHas('status');

    $fresh = $outpass->fresh();
    expect($fresh->status)->toBe('returned');
    expect($fresh->actual_return_at)->not->toBeNull();

    // View printable slip
    $this->get(route('admin.outpass.slip', $outpass))
        ->assertOk()
        ->assertSee('GATE PASS SLIP')
        ->assertSee('Binod Chaudhary')
        ->assertSee('Family visit');
});

it('refuses a gate step that does not follow approved, then left, then returned', function (string $status, string $step, string $message) {
    $this->actingAs(schoolAdmin());
    $student = makeStudent('Binod', $this->s['g5a'], $this->s['year']);
    $outpass = StudentOutpass::create([
        'student_id' => $student->id, 'pass_type' => 'day_outpass', 'reason' => 'Family visit', 'status' => $status,
        'departure_at' => now()->subHours(3), 'expected_return_at' => now()->subHour(),
        'actual_return_at' => $status === 'returned' ? now()->subHour() : null,
    ]);
    $before = $outpass->fresh()->only(['status', 'actual_return_at']);

    $this->from(route('admin.outpass.index'))->post(route($step, $outpass))
        ->assertRedirect(route('admin.outpass.index'))
        ->assertSessionHas('error', $message);

    expect($outpass->fresh()->only(['status', 'actual_return_at']))->toEqual($before);
})->with([
    'leave again after returning' => ['returned', 'admin.outpass.depart', 'This gate pass is closed: the student has already returned.'],
    'leave twice' => ['departed', 'admin.outpass.depart', 'This student has already left on this pass.'],
    'leave before approval' => ['pending', 'admin.outpass.depart', 'This gate pass has not been approved yet.'],
    'leave on a rejected pass' => ['rejected', 'admin.outpass.depart', 'This gate pass was rejected and can no longer be used at the gate.'],
    'return before leaving' => ['approved', 'admin.outpass.return', 'The student has not left on this pass yet: mark the exit first.'],
    'return twice' => ['returned', 'admin.outpass.return', 'This gate pass is closed: the student has already returned.'],
    'return on a cancelled pass' => ['cancelled', 'admin.outpass.return', 'This gate pass was cancelled and can no longer be used at the gate.'],
]);
