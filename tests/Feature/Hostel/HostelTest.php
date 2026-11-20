<?php

use App\Models\BedAllocation;
use App\Models\HostelBuilding;
use App\Models\HostelRoom;
use App\Models\Student;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->s = schoolStructure();
});

it('blocks access when hostel module is disabled', function () {
    app(ModuleManager::class)->override(current_school(), 'hostel', false);
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.hostel.index'))->assertNotFound();
});

it('allows admin to register a hostel building and room', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.hostel.index'))
        ->assertOk()
        ->assertSee('Hostel &amp; Boarding Management', false)
        ->assertSee('Add Hostel Building');

    $this->post(route('admin.hostel.buildings.store'), [
        'name' => 'Mount Annapurna Hostel',
        'type' => 'boys',
        'warden_name' => 'Kiran Thapa',
        'warden_phone' => '9841888888',
        'address' => 'East Campus',
    ])->assertRedirect(route('admin.hostel.index'))
      ->assertSessionHas('status');

    $building = HostelBuilding::where('name', 'Mount Annapurna Hostel')->firstOrFail();

    $this->post(route('admin.hostel.rooms.store', $building), [
        'room_no' => '201',
        'room_type' => 'triple',
        'total_beds' => 3,
        'monthly_fee' => 7500.00,
    ])->assertRedirect(route('admin.hostel.rooms', $building))
      ->assertSessionHas('status');

    $this->assertDatabaseHas('hostel_rooms', [
        'hostel_building_id' => $building->id,
        'room_no' => '201',
        'total_beds' => 3,
    ]);
});

it('allocates bed to a student and vacates it', function () {
    $this->actingAs(schoolAdmin());

    $building = HostelBuilding::create([
        'name' => 'Girls Hostel Block A',
        'type' => 'girls',
        'warden_name' => 'Maya Gurung',
        'warden_phone' => '9841777777',
    ]);

    $room = HostelRoom::create([
        'hostel_building_id' => $building->id,
        'room_no' => '102',
        'room_type' => 'double',
        'total_beds' => 2,
        'monthly_fee' => 9000.00,
    ]);

    $student = Student::create([
        'admission_no' => 'ADM-901',
        'first_name' => 'Anjali',
        'last_name' => 'Shrestha',
        'gender' => \App\Enums\Gender::Female,
        'status' => \App\Enums\StudentStatus::Active,
        'admitted_on' => '2026-04-14',
    ]);

    $this->post(route('admin.hostel.allocations.store'), [
        'student_id' => $student->id,
        'hostel_room_id' => $room->id,
        'bed_no' => 'Bed-1',
        'allocated_at' => today()->toDateString(),
    ])->assertRedirect(route('admin.hostel.allocations'))
      ->assertSessionHas('status');

    $allocation = BedAllocation::where('student_id', $student->id)->firstOrFail();
    expect($allocation->status)->toBe('allocated');
    expect($allocation->bed_no)->toBe('Bed-1');

    // Vacate bed
    $this->post(route('admin.hostel.allocations.vacate', $allocation))
        ->assertRedirect()
        ->assertSessionHas('status');

    expect($allocation->fresh()->status)->toBe('vacated');
});
