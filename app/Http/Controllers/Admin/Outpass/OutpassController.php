<?php

namespace App\Http\Controllers\Admin\Outpass;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use App\Models\Student;
use App\Models\StudentOutpass;
use App\Models\User;
use App\Services\SchoolManagement\Roster;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OutpassController extends Controller
{
    use SchoolRules;

    /** Gate step => the status a pass must have for it. */
    private const GATE_STEP_FROM = ['departed' => 'approved', 'returned' => 'departed'];

    public function index(Request $request): View
    {
        // Teachers see passes of their own sections' students; admins see all.
        $query = StudentOutpass::with(['student', 'approver'])->latest('departure_at')
            ->whereIn('student_id', $this->roster()->visibleStudents($request->user())->select('students.id'));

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

    /** The student is searched as you type (x-admin.student-picker, limited to the user's own sections). */
    public function create(): View
    {
        return view('admin.outpass.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', $this->existsInSchool('students')->whereNull('deleted_at')],
            'pass_type' => ['required', 'in:day_outpass,homepass,medical,emergency'],
            'reason' => ['required', 'string', 'max:255'],
            'departure_at' => ['required', 'date'],
            'expected_return_at' => ['required', 'date', 'after_or_equal:departure_at'],
            'guardian_name' => ['nullable', 'string', 'max:100'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], ['student_id.required' => __('Choose a student from the list.')]);

        $this->authorizeStudent($request->user(), Student::findOrFail($validated['student_id']));
        $validated['approved_by'] = $request->user()->id;
        $validated['status'] = 'approved'; // Instantly approved when created by staff/admin

        StudentOutpass::create($validated);

        return redirect()->route('admin.outpass.index')->with('status', 'Gate outpass created and approved successfully.');
    }

    public function markDeparted(StudentOutpass $outpass): RedirectResponse
    {
        $this->authorizeStudent(request()->user(), $outpass->student()->firstOrFail());
        if (! $this->moveAtGate($outpass, ['status' => 'departed'])) {
            return back()->with('error', $this->refusal($outpass));
        }

        return back()->with('status', 'Student departure recorded at school gate.');
    }

    public function markReturned(StudentOutpass $outpass): RedirectResponse
    {
        $this->authorizeStudent(request()->user(), $outpass->student()->firstOrFail());
        if (! $this->moveAtGate($outpass, ['status' => 'returned', 'actual_return_at' => now()])) {
            return back()->with('error', $this->refusal($outpass));
        }

        return back()->with('status', 'Student safely returned to school campus.');
    }

    public function slip(StudentOutpass $outpass): View
    {
        $this->authorizeStudent(request()->user(), $outpass->student()->firstOrFail());
        $outpass->loadMissing(['student', 'approver']);

        return view('admin.outpass.slip', [
            'outpass' => $outpass,
        ]);
    }

    /**
     * One step at the gate, the same as the app's gate screen (PortalGateController::step): approved →
     * departed → returned, nothing after returned, rejected or cancelled. The current status is part
     * of the update itself, so a double click, or the app at the same moment, cannot apply a step twice.
     *
     * @param  array{status: 'departed'|'returned', actual_return_at?: CarbonInterface}  $changes
     */
    private function moveAtGate(StudentOutpass $outpass, array $changes): bool
    {
        return StudentOutpass::whereKey($outpass->id)
            ->where('status', self::GATE_STEP_FROM[$changes['status']])
            ->update($changes) === 1;
    }

    /** Why the step was refused, from the pass's status now. */
    private function refusal(StudentOutpass $outpass): string
    {
        return match ($outpass->refresh()->status) {
            'pending' => 'This gate pass has not been approved yet.',
            'approved' => 'The student has not left on this pass yet: mark the exit first.',
            'departed' => 'This student has already left on this pass.',
            'returned' => 'This gate pass is closed: the student has already returned.',
            default => __('This gate pass was :status and can no longer be used at the gate.', ['status' => __($outpass->status)]),
        };
    }

    private function roster(): Roster
    {
        return app(Roster::class);
    }

    /** Teachers may only issue or handle passes for students of their own sections. */
    private function authorizeStudent(User $user, Student $student): void
    {
        abort_unless($this->roster()->canViewStudent($user, $student), 403, __('You can only handle gate passes for students in your classes.'));
    }
}
