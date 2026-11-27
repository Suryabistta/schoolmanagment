<?php

namespace App\Http\Controllers\Admin\Transport;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\PickupPoint;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Services\Fees\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        Vehicle::create($request->validate($this->vehicleRules()));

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
        TransportRoute::create($request->validate($this->routeRules()));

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

    /** Students on the bus (search by name or admission number, filter by route); the form searches students as you type. */
    public function assign(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q')), 0, 100);
        $routeId = $request->integer('route') ?: null;

        $assignments = StudentTransport::with(['student', 'route', 'pickupPoint'])
            ->where('status', 'active')
            ->when($search !== '', fn ($q) => $q->whereHas('student', fn ($s) => $s->search($search)))
            ->when($routeId, fn ($q) => $q->where('transport_route_id', $routeId))
            ->latest('id')->paginate(30)->withQueryString();
        $routes = TransportRoute::with('pickupPoints')->orderBy('name')->get();

        return view('admin.transport.assign', [
            'assignments' => $assignments,
            'search' => $search,
            'routeOptions' => $routes->pluck('name', 'id')->all(),
            'routes' => $routes->map(fn (TransportRoute $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'pickup_points' => $r->pickupPoints->map(fn (PickupPoint $p) => [
                    'id' => $p->id, 'stop_name' => $p->stop_name, 'fare' => Money::rupees($p->monthly_fare),
                ])->values(),
            ])->values(),
        ]);
    }

    public function storeAssign(Request $request): RedirectResponse
    {
        $school = current_school()->id;
        $validated = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school)->whereNull('deleted_at')],
            'transport_route_id' => ['required', 'integer', Rule::exists('transport_routes', 'id')->where('school_id', $school)],
            // The stop must be on the chosen route.
            'pickup_point_id' => ['required', 'integer', Rule::exists('pickup_points', 'id')->where('school_id', $school)->where('transport_route_id', $request->integer('transport_route_id'))],
        ], [
            'student_id.required' => __('Choose a student from the list.'),
            'pickup_point_id.exists' => __('Choose a stop on the selected route.'),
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

    public function editVehicle(Vehicle $vehicle): View
    {
        return view('admin.transport.vehicle_create', ['vehicle' => $vehicle]);
    }

    public function updateVehicle(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update($request->validate($this->vehicleRules()));

        return redirect()->route('admin.transport.index')->with('status', 'Vehicle updated.');
    }

    public function destroyVehicle(Vehicle $vehicle): RedirectResponse
    {
        // Routes keep running without a bus until one is assigned again.
        TransportRoute::where('vehicle_id', $vehicle->id)->update(['vehicle_id' => null]);
        $vehicle->delete();

        return redirect()->route('admin.transport.index')->with('status', 'Vehicle removed.');
    }

    public function editRoute(TransportRoute $route): View
    {
        return view('admin.transport.route_create', ['route' => $route, 'vehicles' => Vehicle::orderBy('bus_no')->get()]);
    }

    public function updateRoute(Request $request, TransportRoute $route): RedirectResponse
    {
        $route->update($request->validate($this->routeRules()));

        return redirect()->route('admin.transport.routes')->with('status', 'Route updated.');
    }

    public function destroyRoute(TransportRoute $route): RedirectResponse
    {
        if ($route->studentTransports()->where('status', 'active')->exists()) {
            return back()->with('error', 'Students are still assigned to this route. Move or remove them first.');
        }
        $route->pickupPoints()->delete();
        $route->delete();

        return redirect()->route('admin.transport.routes')->with('status', 'Route deleted.');
    }

    public function destroyPickupPoint(TransportRoute $route, PickupPoint $stop): RedirectResponse
    {
        abort_unless($stop->transport_route_id === $route->id, 404);
        if (StudentTransport::where('pickup_point_id', $stop->id)->where('status', 'active')->exists()) {
            return back()->with('error', 'Students still use this stop. Move them to another stop first.');
        }
        $stop->delete();

        return back()->with('status', 'Stop removed.');
    }

    /** Ends a student's bus assignment (kept for history as "discontinued"). */
    public function destroyAssign(StudentTransport $assignment): RedirectResponse
    {
        $assignment->update(['status' => 'discontinued']);

        return back()->with('status', 'Student removed from the bus.');
    }

    private function vehicleRules(): array
    {
        return [
            'bus_no' => ['required', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
            'driver_name' => ['required', 'string', 'max:100'],
            'driver_phone' => ['required', 'string', 'max:20'],
            'helper_name' => ['nullable', 'string', 'max:100'],
            'helper_phone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,maintenance,inactive'],
        ];
    }

    private function routeRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            // Only this school's vehicles.
            'vehicle_id' => ['nullable', Rule::exists('vehicles', 'id')->where('school_id', current_school()->id)],
            'start_point' => ['required', 'string', 'max:100'],
            'end_point' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
