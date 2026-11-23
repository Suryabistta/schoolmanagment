<?php

use App\Models\BedAllocation;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Guardian;
use App\Models\HostelBuilding;
use App\Models\PickupPoint;
use App\Models\StudentOutpass;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 09:00:00');
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->guardian = Guardian::create(['name' => 'Ram', 'phone' => '9801234567']);
    $this->child->guardians()->attach($this->guardian->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->child->school_id]);
    Sanctum::actingAs($this->guardian, ['portal']);
});

afterEach(fn () => Carbon::setTestNow());

it('shows the child\'s bus, stop and driver contact', function () {
    $this->getJson('/api/v1/portal/transport')->assertOk()->assertJsonPath('data.assigned', false);

    $bus = Vehicle::create(['bus_no' => 'Ba 2 Kha 1234', 'capacity' => 30, 'driver_name' => 'Hari', 'driver_phone' => '9841000000', 'status' => 'active']);
    $route = TransportRoute::create(['name' => 'Route 3', 'vehicle_id' => $bus->id, 'start_point' => 'Kalanki', 'end_point' => 'School']);
    $stop = PickupPoint::create(['transport_route_id' => $route->id, 'stop_name' => 'Chabahil Chowk', 'pickup_time' => '08:15', 'drop_time' => '16:45', 'monthly_fare' => 1500, 'order' => 1]);
    StudentTransport::create(['student_id' => $this->child->id, 'transport_route_id' => $route->id, 'pickup_point_id' => $stop->id, 'academic_year_id' => $this->s['year']->id, 'status' => 'active']);

    $this->getJson('/api/v1/portal/transport')
        ->assertOk()
        ->assertJsonPath('data.assigned', true)
        ->assertJsonPath('data.route.name', 'Route 3')
        ->assertJsonPath('data.vehicle.driver_phone', '9841000000')
        ->assertJsonPath('data.stop.name', 'Chabahil Chowk')
        ->assertJsonPath('data.stop.pickup_time', '08:15');
});

it('shows borrowed books with the late fine so far', function () {
    $book = Book::create(['accession_no' => 'A-1', 'title' => 'Muna Madan', 'author' => 'Laxmi Prasad Devkota', 'total_copies' => 1, 'available_copies' => 0]);
    BookIssue::create(['book_id' => $book->id, 'student_id' => $this->child->id, 'issued_at' => '2026-11-01', 'due_at' => '2026-11-20', 'status' => 'issued']);

    $this->getJson('/api/v1/portal/library')
        ->assertOk()
        ->assertJsonPath('data.borrowed.0.title', 'Muna Madan')
        ->assertJsonPath('data.borrowed.0.overdue_days', 3)
        ->assertJson(fn ($json) => $json->whereType('data.borrowed.0.fine_formatted', 'string')->etc());
});

it('shows the child\'s hostel bed and gate passes', function () {
    $building = HostelBuilding::create(['name' => 'Girls Hostel', 'type' => 'girls', 'warden_name' => 'Maya', 'warden_phone' => '9800000002']);
    $room = $building->rooms()->create(['room_no' => '12', 'room_type' => 'double', 'total_beds' => 2, 'monthly_fee' => 5000]);
    BedAllocation::create(['hostel_room_id' => $room->id, 'student_id' => $this->child->id, 'academic_year_id' => $this->s['year']->id, 'bed_no' => 'B', 'allocated_at' => today(), 'status' => 'active']);
    StudentOutpass::create(['student_id' => $this->child->id, 'pass_type' => 'homepass', 'reason' => 'Dashain', 'departure_at' => now(), 'expected_return_at' => now()->addDays(10), 'status' => 'approved']);

    $this->getJson('/api/v1/portal/hostel')->assertOk()->assertJsonPath('data.room', '12')->assertJsonPath('data.warden_phone', '9800000002');
    $this->getJson('/api/v1/portal/outpasses')->assertOk()->assertJsonPath('data.passes.0.reason', 'Dashain')->assertJsonPath('data.passes.0.type', 'homepass');
});
