<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Guardian;
use App\Models\LeaveRequest;
use App\Models\StaffMember;
use App\Services\Leave\LeaveService;
use App\Services\Mobile\PortalAccess;
use App\Services\SchoolFeatures;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Leave in the app. Parents: their children's requests (?student) and new ones.
 * Staff: their own requests, plus the ones they may decide (class teacher / admin).
 * With the school's "leave requests from the app" switch off (SchoolFeatures::LEAVE) nobody asks for or
 * withdraws leave here; the list and deciding keep working, so requests already waiting can be decided.
 */
class PortalLeaveController extends ApiController
{
    public function __construct(private PortalAccess $access, private LeaveService $leave, private SchoolFeatures $features) {}

    public function index(Request $request): JsonResponse
    {
        $role = $this->access->role($request);
        $account = $request->user();
        // The app shows "Request leave" and "Withdraw" only when it may (students ask their parent).
        $canRequest = $role !== 'student' && $this->features->enabled(SchoolFeatures::LEAVE);

        if (PortalAccess::isFamily($role)) {
            $student = $this->access->child($request);
            $mine = $student ? LeaveRequest::where('student_id', $student->id)->with(['student', 'reviewer'])->latest('from_date')->limit(30)->get() : collect();

            return response()->json(['data' => ['mine' => $mine->map(fn ($l) => $this->json($l))->values(), 'to_review' => [], 'can_request' => $canRequest]]);
        }

        $staffId = StaffMember::where('user_id', $account->id)->value('id');
        $mine = $staffId ? LeaveRequest::where('staff_id', $staffId)->with(['staff', 'reviewer'])->latest('from_date')->limit(30)->get() : collect();
        $toReview = $this->leave->reviewable($account)->pending()
            ->when($staffId, fn ($q) => $q->where(fn ($q) => $q->whereNull('staff_id')->orWhere('staff_id', '!=', $staffId)))
            ->orderBy('from_date')->limit(50)->get();

        return response()->json(['data' => [
            'mine' => $mine->map(fn ($l) => $this->json($l))->values(),
            'to_review' => $toReview->map(fn ($l) => $this->json($l))->values(),
            'can_request' => $canRequest,
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $role = $this->access->role($request);
        $this->features->require(SchoolFeatures::LEAVE);
        abort_if($role === 'student', 403, 'Ask your parent to request leave.');
        $data = $request->validate([
            'from_date' => ['required', 'date_format:Y-m-d'],
            'to_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        [$from, $to] = [Carbon::parse($data['from_date'])->startOfDay(), Carbon::parse($data['to_date'])->startOfDay()];

        $leave = $role === 'guardian'
            ? $this->leave->requestForStudent($request->user(), $this->access->child($request) ?? abort(404, 'No child is linked to your account yet.'), $from, $to, $data['reason'])
            : $this->leave->requestForStaff($request->user(), $from, $to, $data['reason']);

        return response()->json(['data' => $this->json($leave->load(['student', 'staff']))], 201);
    }

    public function cancel(Request $request, LeaveRequest $leave): JsonResponse
    {
        abort_if($this->access->role($request) === 'student', 403, 'Ask your parent to cancel it.');
        $this->features->require(SchoolFeatures::LEAVE);
        $account = $request->user();
        $owns = $account instanceof Guardian
            ? $leave->type === LeaveRequest::TYPE_STUDENT && $account->students()->whereKey($leave->student_id)->exists()
            : $leave->staff?->user_id === $account->id;
        abort_unless($owns, 403, 'You can only cancel your own requests.');
        $this->leave->cancel($leave);

        return response()->json(['data' => $this->json($leave)]);
    }

    public function decide(Request $request, LeaveRequest $leave): JsonResponse
    {
        abort_if(PortalAccess::isFamily($this->access->role($request)), 403, 'Only staff can decide leave.');
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['nullable', 'string', 'max:300']]);
        $this->leave->decide($request->user(), $leave, $data['decision'] === 'approve', $data['note'] ?? null);

        return response()->json(['data' => $this->json($leave->fresh(['student', 'staff', 'reviewer']))]);
    }

    /** @return array<string, mixed> */
    private function json(LeaveRequest $l): array
    {
        return [
            'id' => $l->id,
            'type' => $l->type,
            'name' => $l->personName(),
            'from_date' => $l->from_date->toDateString(),
            'to_date' => $l->to_date->toDateString(),
            'from_bs' => NepaliDate::bs($l->from_date, 'Y-m-d'),
            'to_bs' => NepaliDate::bs($l->to_date, 'Y-m-d'),
            'days' => $l->days(),
            'reason' => $l->reason,
            'status' => $l->status,
            'review_note' => $l->review_note,
            'reviewed_by' => $l->reviewer?->name,
        ];
    }
}
