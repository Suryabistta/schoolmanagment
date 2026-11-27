<?php

namespace App\Http\Controllers\Admin\Attendance;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\StaffMember;
use App\Services\Leave\LeaveService;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Leave requests on the web: staff request their own; class teachers and admins decide. */
class LeaveController extends Controller
{
    public function __construct(private LeaveService $leave) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = in_array($request->query('status'), array_keys(LeaveRequest::STATUSES), true) ? $request->query('status') : 'pending';
        $staffId = StaffMember::where('user_id', $user->id)->value('id');

        return view('admin.attendance.leave.index', [
            'status' => $status,
            'toReview' => $this->leave->reviewable($user)->where('status', $status)
                ->when($staffId, fn ($q) => $q->where(fn ($q) => $q->whereNull('staff_id')->orWhere('staff_id', '!=', $staffId)))
                ->orderBy('from_date')->paginate(25)->withQueryString(),
            'mine' => $staffId ? LeaveRequest::where('staff_id', $staffId)->with('reviewer')->latest('from_date')->limit(10)->get() : collect(),
            'hasStaffRecord' => $staffId !== null,
            'pendingCount' => $this->leave->reviewable($user)->pending()->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);
        [$from, $to] = [$this->date($request, 'from_date'), $this->date($request, 'to_date')];
        $this->leave->requestForStaff($request->user(), $from, $to, $request->string('reason'));

        return back()->with('success', 'Leave requested. A school admin will review it.');
    }

    public function decide(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['nullable', 'string', 'max:300']]);
        $this->leave->decide($request->user(), $leave, $data['decision'] === 'approve', $data['note'] ?? null);

        return back()->with('success', $data['decision'] === 'approve'
            ? __('Leave approved for :name.', ['name' => $leave->personName()])
            : __('Leave rejected for :name.', ['name' => $leave->personName()]));
    }

    public function cancel(Request $request, LeaveRequest $leave): RedirectResponse
    {
        abort_unless($leave->staff?->user_id === $request->user()->id, 403);
        $this->leave->cancel($leave);

        return back()->with('success', 'Leave request cancelled.');
    }

    /** AD date, or the BS text in "{field}_bs" when filled (same as the other date fields). */
    private function date(Request $request, string $field): Carbon
    {
        $bs = trim((string) $request->input($field.'_bs'));
        $date = $bs !== '' ? NepaliDate::toAd($bs) : (strtotime((string) $request->input($field)) ? Carbon::parse($request->input($field)) : null);
        if (! $date) {
            throw ValidationException::withMessages([$field => __('Enter a valid date.')]);
        }

        return $date->startOfDay();
    }
}
