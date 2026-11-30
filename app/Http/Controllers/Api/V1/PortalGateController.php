<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\StudentOutpass;
use App\Models\User;
use App\Services\Mobile\PortalAccess;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Staff at the gate: today's passes, and marking a student as left or returned. */
class PortalGateController extends Controller
{
    public function __construct(private PortalAccess $access, private Roster $roster) {}

    /** Passes still in play: leaving today, or out and not back yet. */
    public function index(Request $request): JsonResponse
    {
        $user = $this->staff($request);

        $passes = StudentOutpass::with('student.currentEnrollment.section.schoolClass')
            ->whereIn('student_id', $this->roster->visibleStudents($user)->select('students.id'))
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('status', 'approved')->whereDate('departure_at', '<=', today()))
                ->orWhere('status', 'departed'))
            ->orderByRaw("case when status = 'departed' then 0 else 1 end")
            ->orderBy('departure_at')
            ->limit(100)->get();

        return response()->json(['data' => $passes->map(fn (StudentOutpass $o) => $this->json($o))->values()]);
    }

    /**
     * Next step at the gate: approved -> departed -> returned. The status it must have is part of the update
     * itself (as in the web's OutpassController::moveAtGate()), so two phones at the gate, or the app and the
     * web at the same moment, cannot apply one step twice.
     */
    public function step(Request $request, StudentOutpass $outpass): JsonResponse
    {
        $user = $this->staff($request);
        abort_unless($this->roster->canViewStudent($user, $outpass->student()->firstOrFail()), 403, 'You can only handle gate passes for students in your classes.');
        $data = $request->validate(['to' => ['required', 'in:departed,returned']]);

        $from = ['departed' => 'approved', 'returned' => 'departed'][$data['to']];
        $moved = StudentOutpass::whereKey($outpass->id)->where('status', $from)->update($data['to'] === 'returned'
            ? ['status' => 'returned', 'actual_return_at' => now()]
            : ['status' => 'departed']) === 1;
        abort_unless($moved, 422, 'This pass has already moved on.');

        return response()->json(['data' => $this->json($outpass->fresh('student.currentEnrollment.section.schoolClass'))]);
    }

    private function staff(Request $request): User
    {
        $this->access->requireModule('outpass');
        $user = $request->user();
        abort_unless($user instanceof User && in_array($this->access->role($request), ['teacher', 'admin'], true), 403, 'Only teachers and admins handle gate passes.');

        return $user;
    }

    private function json(StudentOutpass $o): array
    {
        $late = $o->status === 'departed' && $o->expected_return_at?->isPast();

        return [
            'id' => $o->id,
            'student' => $o->student?->fullName(),
            'class' => $o->student?->currentEnrollment?->section?->label(),
            'type' => str_replace('_', ' ', (string) $o->pass_type),
            'reason' => $o->reason,
            'status' => $o->status,
            'departure' => $o->departure_at?->format('H:i'),
            'expected_return' => $o->expected_return_at?->format('H:i'),
            'overdue' => (bool) $late,
            'picked_up_by' => $o->guardian_name,
            'guardian_phone' => $o->guardian_phone,
        ];
    }
}
