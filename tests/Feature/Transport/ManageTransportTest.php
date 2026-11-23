<?php

use App\Models\Book;
use App\Models\BookIssue;
use App\Models\HostelBuilding;
use App\Models\PickupPoint;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Models\Vehicle;

it('edits and deletes transport, hostel and library records, refusing while in use', function () {
    $admin = schoolAdmin();
    $s = schoolStructure();
    $child = makeStudent('Sita', $s['g5a'], $s['year']);
    $bus = Vehicle::create(['bus_no' => 'Ba 1 Ka 1', 'capacity' => 30, 'driver_name' => 'Hari', 'driver_phone' => '9841000000', 'status' => 'active']);
    $route = TransportRoute::create(['name' => 'Route 1', 'vehicle_id' => $bus->id, 'start_point' => 'A', 'end_point' => 'School']);
    $stop = PickupPoint::create(['transport_route_id' => $route->id, 'stop_name' => 'Chowk', 'monthly_fare' => 1000, 'order' => 1]);
    $assignment = StudentTransport::create(['student_id' => $child->id, 'transport_route_id' => $route->id, 'pickup_point_id' => $stop->id, 'academic_year_id' => $s['year']->id, 'status' => 'active']);

    $this->actingAs($admin)->get(route('admin.transport.vehicles.edit', $bus))->assertOk()->assertSee('Ba 1 Ka 1');
    $this->actingAs($admin)->put(route('admin.transport.vehicles.update', $bus), ['bus_no' => 'Ba 1 Ka 2', 'capacity' => 32, 'driver_name' => 'Hari', 'driver_phone' => '9841000000', 'status' => 'maintenance'])->assertRedirect();
    expect($bus->fresh()->bus_no)->toBe('Ba 1 Ka 2');

    $this->actingAs($admin)->delete(route('admin.transport.routes.destroy', $route))->assertSessionHas('error');
    $this->actingAs($admin)->delete(route('admin.transport.routes.stops.destroy', [$route, $stop]))->assertSessionHas('error');
    $this->actingAs($admin)->delete(route('admin.transport.assign.destroy', $assignment))->assertRedirect();
    expect($assignment->fresh()->status)->toBe('discontinued');
    $this->actingAs($admin)->delete(route('admin.transport.routes.destroy', $route))->assertRedirect(route('admin.transport.routes'));
    expect(TransportRoute::count())->toBe(0);

    // Another school's vehicle cannot be put on a route.
    $other = $this->makeSchool('other');
    $this->actAsSchool($other);
    $foreignBus = Vehicle::create(['bus_no' => 'X', 'capacity' => 1, 'driver_name' => 'X', 'driver_phone' => '9800000000', 'status' => 'active']);
    $this->actAsSchool($this->school);
    $this->actingAs($admin)->post(route('admin.transport.routes.store'), ['name' => 'R', 'vehicle_id' => $foreignBus->id, 'start_point' => 'A', 'end_point' => 'B'])->assertSessionHasErrors('vehicle_id');

    $hostel = HostelBuilding::create(['name' => 'Boys', 'type' => 'boys', 'warden_name' => 'W', 'warden_phone' => '9800000001']);
    $this->actingAs($admin)->put(route('admin.hostel.buildings.update', $hostel), ['name' => 'Boys Hostel', 'type' => 'boys', 'warden_name' => 'W', 'warden_phone' => '9800000001'])->assertRedirect();
    expect($hostel->fresh()->name)->toBe('Boys Hostel');
    $this->actingAs($admin)->delete(route('admin.hostel.buildings.destroy', $hostel))->assertRedirect();

    $book = Book::create(['accession_no' => 'B1', 'title' => 'Muna Madan', 'author' => 'Devkota', 'total_copies' => 1, 'available_copies' => 0]);
    BookIssue::create(['book_id' => $book->id, 'student_id' => $child->id, 'issued_at' => today(), 'due_at' => today()->addWeek(), 'status' => 'issued']);
    $this->actingAs($admin)->delete(route('admin.library.destroy', $book))->assertSessionHas('error');
});
