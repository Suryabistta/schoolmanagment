<?php

namespace App\Http\Controllers\Admin\Attendance;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Services\Attendance\AttendanceService;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Simple daily staff attendance (school admins; requires the staff module). */
class StaffAttendanceController extends Controller
{
    use ResolvesDate;

    public function __construct(private AttendanceService $attendance, private AuditLogger $audit) {}

    public function edit(Request $request): View
    {
        $date = $this->resolveDate($request);

        return view('admin.attendance.staff.edit', [
            'date' => $date,
            'holiday' => $this->attendance->holidayOn($date),
            'staff' => StaffMember::active()->orderBy('name')->get(),
            'records' => StaffAttendance::whereDate('date', $date->toDateString())->get()->keyBy('staff_id'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $date = $this->resolveDate($request);
        $back = redirect()->route('admin.attendance.staff.edit', ['date' => $date->toDateString()]);
        if ($date->gt(today())) {
            return $back->with('error', 'Attendance cannot be marked for a future date.');
        }

        $data = $request->validate([
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
            'attendance.*.remark' => ['nullable', 'string', 'max:150'],
        ]);

        $staffIds = StaffMember::active()->pluck('id')->all();
        $existing = StaffAttendance::whereDate('date', $date->toDateString())->get()->keyBy('staff_id');
        $changes = [];
        $created = 0;

        DB::transaction(function () use ($data, $staffIds, $existing, $date, $request, &$changes, &$created) {
            foreach ($data['attendance'] as $staffId => $entry) {
                if (! in_array((int) $staffId, $staffIds, true)) {
                    continue;
                }
                $status = AttendanceStatus::from($entry['status']);
                $remark = filled($entry['remark'] ?? null) ? trim($entry['remark']) : null;
                $record = $existing->get((int) $staffId);
                if (! $record) {
                    StaffAttendance::create(['staff_id' => (int) $staffId, 'date' => $date->toDateString(), 'status' => $status, 'remark' => $remark, 'marked_by' => $request->user()->id]);
                    $created++;
                } elseif ($record->status !== $status || $record->remark !== $remark) {
                    $changes[] = ['staff_id' => (int) $staffId, 'from' => $record->status->value, 'to' => $status->value];
                    $record->update(['status' => $status, 'remark' => $remark, 'marked_by' => $request->user()->id]);
                }
            }
        });

        if ($created) {
            $this->audit->log('staff_attendance.marked', null, ['date' => $date->toDateString(), 'count' => $created]);
        }
        if ($changes) {
            $this->audit->log('staff_attendance.updated', null, ['date' => $date->toDateString(), 'changes' => $changes]);
        }

        return $back->with('success', 'Staff attendance saved.');
    }
}
