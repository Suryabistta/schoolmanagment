<?php

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\PickupPoint;
use App\Models\Student;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;

beforeEach(function () {
    $this->s = schoolStructure();
});

it('blocks access when transport module is disabled', function () {
    app(ModuleManager::class)->override(current_school(), 'transport', false);
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.transport.index'))->assertNotFound();
});

it('allows admin to register a vehicle to fleet', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.transport.index'))
        ->assertOk()
        ->assertSee('Bus Fleet &amp; Transport', false)
        ->assertSee('Add Vehicle');

    $this->post(route('admin.transport.vehicles.store'), [
        'bus_no' => 'Ba 2 Ka 4567',
        'model' => 'Eicher Skyline 36-seater',
        'capacity' => 36,
        'driver_name' => 'Hari Bahadur Shrestha',
        'driver_phone' => '9851012345',
        'status' => 'active',
    ])->assertRedirect(route('admin.transport.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('vehicles', [
        'bus_no' => 'Ba 2 Ka 4567',
        'driver_name' => 'Hari Bahadur Shrestha',
        'capacity' => 36,
    ]);
});

it('creates a transit route and adds pickup stops', function () {
    $this->actingAs(schoolAdmin());

    $vehicle = Vehicle::create([
        'bus_no' => 'Ba 1 Ka 9999',
        'capacity' => 30,
        'driver_name' => 'Prem Gurung',
        'driver_phone' => '9841000000',
        'status' => 'active',
    ]);

    $this->post(route('admin.transport.routes.store'), [
        'name' => 'Route 1 - Lagankhel to Balkumari',
        'vehicle_id' => $vehicle->id,
        'start_point' => 'Lagankhel Bus Park',
        'end_point' => 'School Campus',
    ])->assertRedirect(route('admin.transport.routes'))
        ->assertSessionHas('status');

    $route = TransportRoute::where('name', 'Route 1 - Lagankhel to Balkumari')->firstOrFail();

    $this->post(route('admin.transport.routes.stops.store', $route), [
        'stop_name' => 'Kumaripati Chowk',
        'pickup_time' => '07:30 AM',
        'monthly_fare' => 1200.00,
    ])->assertRedirect(route('admin.transport.routes'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('pickup_points', [
        'transport_route_id' => $route->id,
        'stop_name' => 'Kumaripati Chowk',
        'monthly_fare' => 1200.00,
    ]);
});

it('assigns a student to a transport route and stop', function () {
    $this->actingAs(schoolAdmin());

    $vehicle = Vehicle::create([
        'bus_no' => 'Ba 1 Ka 1111',
        'capacity' => 30,
        'driver_name' => 'Driver 1',
        'driver_phone' => '9841111111',
        'status' => 'active',
    ]);

    $route = TransportRoute::create([
        'name' => 'Route 2',
        'vehicle_id' => $vehicle->id,
        'start_point' => 'Kalanki',
        'end_point' => 'School Campus',
    ]);

    $stop = PickupPoint::create([
        'transport_route_id' => $route->id,
        'stop_name' => 'Kuleshwor',
        'monthly_fare' => 1500.00,
    ]);

    $student = Student::create([
        'admission_no' => 'ADM-701',
        'first_name' => 'Suman',
        'last_name' => 'Shrestha',
        'gender' => Gender::Male,
        'status' => StudentStatus::Active,
        'admitted_on' => '2026-04-14',
    ]);

    $this->post(route('admin.transport.assign.store'), [
        'student_id' => $student->id,
        'transport_route_id' => $route->id,
        'pickup_point_id' => $stop->id,
    ])->assertRedirect(route('admin.transport.assign'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('student_transports', [
        'student_id' => $student->id,
        'transport_route_id' => $route->id,
        'pickup_point_id' => $stop->id,
        'status' => 'active',
    ]);
});

it('rejects another school\'s student and a stop from another route', function () {
    $route = TransportRoute::create(['name' => 'Route 1', 'start_point' => 'Kalanki', 'end_point' => 'School']);
    $otherRoute = TransportRoute::create(['name' => 'Route 2', 'start_point' => 'Balaju', 'end_point' => 'School']);
    $otherStop = PickupPoint::create(['transport_route_id' => $otherRoute->id, 'stop_name' => 'Balaju Chowk', 'monthly_fare' => 1200]);
    $foreign = app(CurrentSchool::class)->run($this->makeSchool('other'), function () {
        $s = schoolStructure();

        return makeStudent('Sita', $s['g5a'], $s['year']);
    });

    $this->actingAs(schoolAdmin())->post(route('admin.transport.assign.store'), [
        'student_id' => $foreign->id, 'transport_route_id' => $route->id, 'pickup_point_id' => $otherStop->id,
    ])->assertSessionHasErrors(['student_id', 'pickup_point_id' => 'Choose a stop on the selected route.']);

    expect(StudentTransport::count())->toBe(0);
});

it('finds bus students by name and route, showing fares in rupees', function () {
    $route = TransportRoute::create(['name' => 'Route 1', 'start_point' => 'Kalanki', 'end_point' => 'School']);
    $stop = PickupPoint::create(['transport_route_id' => $route->id, 'stop_name' => 'Kuleshwor', 'monthly_fare' => 125000]);
    foreach (['Sita', 'Mina'] as $name) {
        StudentTransport::create(['student_id' => makeStudent($name, $this->s['g5a'], $this->s['year'])->id, 'transport_route_id' => $route->id, 'pickup_point_id' => $stop->id, 'academic_year_id' => $this->s['year']->id, 'status' => 'active']);
    }

    $this->actingAs(schoolAdmin())->get(route('admin.transport.assign', ['q' => 'Sita', 'route' => $route->id]))
        ->assertOk()->assertSee('Sita Testkumar')->assertDontSee('Mina Testkumar')->assertSee('रु 1,25,000.00');
});
