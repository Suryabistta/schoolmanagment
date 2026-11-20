<?php

namespace App\Http\Controllers\Admin\Outpass;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentOutpass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OutpassController extends Controller
{
    public function index(Request $request): View
    {
        $query = StudentOutpass::with(['student', 'approver'])->latest('departure_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('pass_type')) {
            $query->where('pass_type', $request->string('pass_type'));
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->whereHas('student', function ($q) use ($term) {
                $q->where('first_name', 'like', $term)
                  ->orWhere('last_name', 'like', $term)
                  ->orWhere('admission_no', 'like', $term);
            });
        }

        $outpasses = $query->paginate(20)->withQueryString();

        $stats = [
            'total_passes' => StudentOutpass::count(),
            'pending_approval' => StudentOutpass::where('status', 'pending')->count(),
            'currently_departed' => StudentOutpass::where('status', 'departed')->count(),
            'returned_today' => StudentOutpass::where('status', 'returned')->whereDate('actual_return_at', today())->count(),
        ];

        return view('admin.outpass.index', [
            'outpasses' => $outpasses,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        $students = Student::active()->orderBy('first_name')->get();

        return view('admin.outpass.create', [
            'students' => $students,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'pass_type' => ['required', 'in:day_outpass,homepass,medical,emergency'],
            'reason' => ['required', 'string', 'max:255'],
            'departure_at' => ['required', 'date'],
            'expected_return_at' => ['required', 'date', 'after_or_equal:departure_at'],
            'guardian_name' => ['nullable', 'string', 'max:100'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['approved_by'] = $request->user()->id;
        $validated['status'] = 'approved'; // Instantly approved when created by staff/admin

        StudentOutpass::create($validated);

        return redirect()->route('admin.outpass.index')->with('status', 'Gate outpass created and approved successfully.');
    }

    public function markDeparted(StudentOutpass $outpass): RedirectResponse
    {
        $outpass->update(['status' => 'departed']);

        return back()->with('status', 'Student departure recorded at school gate.');
    }

    public function markReturned(StudentOutpass $outpass): RedirectResponse
    {
        $outpass->update([
            'status' => 'returned',
            'actual_return_at' => now(),
        ]);

        return back()->with('status', 'Student safely returned to school campus.');
    }

    public function slip(StudentOutpass $outpass): View
    {
        $outpass->loadMissing(['student', 'approver']);

        return view('admin.outpass.slip', [
            'outpass' => $outpass,
        ]);
    }
}
