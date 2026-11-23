<?php

namespace App\Http\Controllers\Admin\Hostel;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\BedAllocation;
use App\Models\HostelBuilding;
use App\Models\HostelRoom;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelController extends Controller
{
    public function index(): View
    {
        $buildings = HostelBuilding::withCount('rooms')->with('rooms.allocations')->latest('id')->get();

        $totalBeds = (int) HostelRoom::sum('total_beds');
        $occupiedBeds = BedAllocation::where('status', 'allocated')->count();
        $vacantBeds = max(0, $totalBeds - $occupiedBeds);

        $stats = [
            'total_buildings' => $buildings->count(),
            'total_rooms' => HostelRoom::count(),
            'total_beds' => $totalBeds,
            'occupied_beds' => $occupiedBeds,
            'vacant_beds' => $vacantBeds,
        ];

        return view('admin.hostel.index', [
            'buildings' => $buildings,
            'stats' => $stats,
        ]);
    }

    public function createBuilding(): View
    {
        return view('admin.hostel.building_create');
    }

    public function storeBuilding(Request $request): RedirectResponse
    {
        HostelBuilding::create($request->validate($this->buildingRules()));

        return redirect()->route('admin.hostel.index')->with('status', 'Hostel building added successfully.');
    }

    public function rooms(HostelBuilding $building): View
    {
        $building->loadMissing('rooms.allocations.student');

        return view('admin.hostel.rooms', [
            'building' => $building,
        ]);
    }

    public function storeRoom(Request $request, HostelBuilding $building): RedirectResponse
    {
        $validated = $request->validate([
            'room_no' => ['required', 'string', 'max:20'],
            'room_type' => ['required', 'in:single,double,triple,dormitory'],
            'total_beds' => ['required', 'integer', 'min:1'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
        ]);

        $building->rooms()->create($validated);

        return redirect()->route('admin.hostel.rooms', $building)->with('status', 'Room added to building.');
    }

    public function allocations(): View
    {
        $allocations = BedAllocation::with(['student', 'room.building'])
            ->latest('id')
            ->paginate(20);

        return view('admin.hostel.allocations', [
            'allocations' => $allocations,
        ]);
    }

    public function createAllocation(): View
    {
        $students = Student::active()->orderBy('first_name')->get();
        $buildings = HostelBuilding::with('rooms')->get();

        return view('admin.hostel.allocate', [
            'students' => $students,
            'buildings' => $buildings,
        ]);
    }

    public function storeAllocation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'hostel_room_id' => ['required', 'exists:hostel_rooms,id'],
            'bed_no' => ['required', 'string', 'max:20'],
            'allocated_at' => ['required', 'date'],
        ]);

        $room = HostelRoom::findOrFail($validated['hostel_room_id']);
        $currentOccupants = $room->allocations()->where('status', 'allocated')->count();
        if ($currentOccupants >= $room->total_beds) {
            return back()->withErrors(['hostel_room_id' => 'This room has reached maximum bed capacity.'])->withInput();
        }

        $currentYear = AcademicYear::current()->first();

        BedAllocation::create([
            'student_id' => $validated['student_id'],
            'hostel_room_id' => $room->id,
            'academic_year_id' => $currentYear?->id,
            'bed_no' => $validated['bed_no'],
            'allocated_at' => $validated['allocated_at'],
            'status' => 'allocated',
        ]);

        return redirect()->route('admin.hostel.allocations')->with('status', 'Student assigned to hostel room.');
    }

    public function vacate(BedAllocation $allocation): RedirectResponse
    {
        $allocation->update([
            'status' => 'vacated',
            'vacated_at' => today(),
        ]);

        return back()->with('status', 'Bed marked as vacated.');
    }

    public function editBuilding(HostelBuilding $building): View
    {
        return view('admin.hostel.building_create', ['building' => $building]);
    }

    public function updateBuilding(Request $request, HostelBuilding $building): RedirectResponse
    {
        $building->update($request->validate($this->buildingRules()));

        return redirect()->route('admin.hostel.index')->with('status', 'Hostel updated.');
    }

    public function destroyBuilding(HostelBuilding $building): RedirectResponse
    {
        if (BedAllocation::whereIn('hostel_room_id', $building->rooms()->select('id'))->where('status', 'active')->exists()) {
            return back()->with('error', 'Students still live in this hostel. Vacate their beds first.');
        }
        $building->rooms()->delete();
        $building->delete();

        return redirect()->route('admin.hostel.index')->with('status', 'Hostel deleted.');
    }

    public function destroyRoom(HostelBuilding $building, HostelRoom $room): RedirectResponse
    {
        abort_unless($room->hostel_building_id === $building->id, 404);
        if (BedAllocation::where('hostel_room_id', $room->id)->where('status', 'active')->exists()) {
            return back()->with('error', 'This room has students. Vacate their beds first.');
        }
        $room->delete();

        return back()->with('status', 'Room removed.');
    }

    private function buildingRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:boys,girls,co-ed'],
            'warden_name' => ['required', 'string', 'max:100'],
            'warden_phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }
}
