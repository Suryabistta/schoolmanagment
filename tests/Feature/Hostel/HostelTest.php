<?php

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\BedAllocation;
use App\Models\HostelBuilding;
use App\Models\HostelRoom;
use App\Models\Student;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;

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
        'gender' => Gender::Female,
        'status' => StudentStatus::Active,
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

function hostelRoom(int $beds = 2): HostelRoom
{
    $building = HostelBuilding::create(['name' => 'Block A', 'type' => 'girls', 'warden_name' => 'Maya', 'warden_phone' => '9841777777']);

    return HostelRoom::create(['hostel_building_id' => $building->id, 'room_no' => '102', 'room_type' => 'double', 'total_beds' => $beds, 'monthly_fee' => 9000]);
}

it('does not give a student a second bed, or a bed someone sleeps in', function () {
    $room = hostelRoom();
    $sita = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    $mina = makeStudent('Mina', $this->s['g5a'], $this->s['year']);
    $this->actingAs(schoolAdmin());
    $this->post(route('admin.hostel.allocations.store'), ['student_id' => $sita->id, 'hostel_room_id' => $room->id, 'bed_no' => '1', 'allocated_at' => today()->toDateString()]);

    $this->post(route('admin.hostel.allocations.store'), ['student_id' => $sita->id, 'hostel_room_id' => $room->id, 'bed_no' => '2', 'allocated_at' => today()->toDateString()])
        ->assertSessionHasErrors(['student_id' => 'This student already has a bed (Block A, room 102). Vacate it first.']);
    $this->post(route('admin.hostel.allocations.store'), ['student_id' => $mina->id, 'hostel_room_id' => $room->id, 'bed_no' => '1', 'allocated_at' => today()->toDateString()])
        ->assertSessionHasErrors(['bed_no' => 'Someone already sleeps in this bed. Choose another bed number.']);

    expect(BedAllocation::count())->toBe(1);
});

it('records a bed being vacated again after a later student leaves it', function () {
    $room = hostelRoom();
    $this->actingAs(schoolAdmin());
    foreach (['Sita', 'Mina'] as $name) {
        $allocation = BedAllocation::create(['student_id' => makeStudent($name, $this->s['g5a'], $this->s['year'])->id, 'hostel_room_id' => $room->id, 'bed_no' => '1', 'allocated_at' => today(), 'status' => 'allocated']);
        $this->post(route('admin.hostel.allocations.vacate', $allocation))->assertSessionHas('status');
    }

    expect(BedAllocation::where('status', 'vacated')->count())->toBe(2);
});

it('rejects another school\'s student for a bed', function () {
    $room = hostelRoom();
    $foreign = app(CurrentSchool::class)->run($this->makeSchool('other'), function () {
        $s = schoolStructure();

        return makeStudent('Sita', $s['g5a'], $s['year']);
    });

    $this->actingAs(schoolAdmin())->post(route('admin.hostel.allocations.store'), ['student_id' => $foreign->id, 'hostel_room_id' => $room->id, 'bed_no' => '1', 'allocated_at' => today()->toDateString()])
        ->assertSessionHasErrors('student_id');

    expect(BedAllocation::count())->toBe(0);
});

it('finds bed allocations by student, and lists only current residents by default', function () {
    $room = hostelRoom(3);
    BedAllocation::create(['student_id' => makeStudent('Sita', $this->s['g5a'], $this->s['year'])->id, 'hostel_room_id' => $room->id, 'bed_no' => '1', 'allocated_at' => today(), 'status' => 'allocated']);
    BedAllocation::create(['student_id' => makeStudent('Mina', $this->s['g5a'], $this->s['year'])->id, 'hostel_room_id' => $room->id, 'bed_no' => '2', 'allocated_at' => today(), 'status' => 'vacated']);

    $this->actingAs(schoolAdmin())->get(route('admin.hostel.allocations'))->assertOk()->assertSee('Sita Testkumar')->assertDontSee('Mina Testkumar');
    $this->get(route('admin.hostel.allocations', ['status' => 'all', 'q' => 'Mina']))->assertSee('Mina Testkumar')->assertDontSee('Sita Testkumar');
});
