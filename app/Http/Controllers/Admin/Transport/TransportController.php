<?php

namespace App\Http\Controllers\Admin\Transport;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\PickupPoint;
use App\Models\Student;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransportController extends Controller
{
    public function index(): View
    {
        $vehicles = Vehicle::withCount('routes')->latest('id')->get();

        $stats = [
            'total_vehicles' => $vehicles->count(),
            'total_routes' => TransportRoute::count(),
            'total_stops' => PickupPoint::count(),
            'assigned_students' => StudentTransport::where('status', 'active')->count(),
        ];

        return view('admin.transport.index', [
            'vehicles' => $vehicles,
            'stats' => $stats,
        ]);
    }

    public function createVehicle(): View
    {
        return view('admin.transport.vehicle_create');
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bus_no' => ['required', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
            'driver_name' => ['required', 'string', 'max:100'],
            'driver_phone' => ['required', 'string', 'max:20'],
            'helper_name' => ['nullable', 'string', 'max:100'],
            'helper_phone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,maintenance,inactive'],
        ]);

        Vehicle::create($validated);

        return redirect()->route('admin.transport.index')->with('status', 'Vehicle added to school fleet successfully.');
    }

    public function routes(): View
    {
        $routes = TransportRoute::with(['vehicle', 'pickupPoints'])->withCount('studentTransports')->latest('id')->get();
        $vehicles = Vehicle::where('status', 'active')->get();

        return view('admin.transport.routes', [
            'routes' => $routes,
            'vehicles' => $vehicles,
        ]);
    }

    public function createRoute(): View
    {
        $vehicles = Vehicle::where('status', 'active')->orderBy('bus_no')->get();

        return view('admin.transport.route_create', [
            'vehicles' => $vehicles,
        ]);
    }

    public function storeRoute(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'start_point' => ['required', 'string', 'max:100'],
            'end_point' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        TransportRoute::create($validated);

        return redirect()->route('admin.transport.routes')->with('status', 'Bus route created successfully.');
    }

    public function storePickupPoint(Request $request, TransportRoute $route): RedirectResponse
    {
        $validated = $request->validate([
            'stop_name' => ['required', 'string', 'max:100'],
            'pickup_time' => ['nullable', 'string', 'max:20'],
            'drop_time' => ['nullable', 'string', 'max:20'],
            'monthly_fare' => ['required', 'numeric', 'min:0'],
        ]);

        $route->pickupPoints()->create($validated);

        return redirect()->route('admin.transport.routes')->with('status', 'Pickup stop added to route.');
    }

    public function assign(): View
    {
        $assignments = StudentTransport::with(['student', 'route', 'pickupPoint'])->latest('id')->paginate(20);
        $students = Student::active()->orderBy('first_name')->get();
        $routes = TransportRoute::with('pickupPoints')->get();

        return view('admin.transport.assign', [
            'assignments' => $assignments,
            'students' => $students,
            'routes' => $routes,
        ]);
    }

    public function storeAssign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'transport_route_id' => ['required', 'exists:transport_routes,id'],
            'pickup_point_id' => ['required', 'exists:pickup_points,id'],
        ]);

        $currentYear = AcademicYear::current()->first();

        StudentTransport::updateOrCreate(
            [
                'student_id' => $validated['student_id'],
                'academic_year_id' => $currentYear?->id,
            ],
            [
                'transport_route_id' => $validated['transport_route_id'],
                'pickup_point_id' => $validated['pickup_point_id'],
                'status' => 'active',
            ]
        );

        return redirect()->route('admin.transport.assign')->with('status', 'Student bus transport assigned successfully.');
    }
}
