<?php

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
        'gender' => \App\Enums\Gender::Male,
        'status' => \App\Enums\StudentStatus::Active,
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
        'gender' => \App\Enums\Gender::Male,
        'status' => \App\Enums\StudentStatus::Active,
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
