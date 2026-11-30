<?php

namespace App\Http\Controllers\Admin\Attendance;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Services\Attendance\AttendanceService;
use App\Services\AuditLogger;
use App\Support\Csv;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
                    // The office's mark wins over an app check-in (its times are kept).
                    $record->update(['status' => $status, 'remark' => $remark, 'marked_by' => $request->user()->id, 'source' => StaffAttendance::SOURCE_WEB]);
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

    /** Month report (BS, ?year=&month=): per staff member counts and %, or CSV with ?export=1. */
    public function report(Request $request): View|StreamedResponse
    {
        [$cy, $cm] = $this->attendance->currentBsMonth();
        $year = $request->integer('year') ?: $cy;
        $month = min(12, max(1, $request->integer('month') ?: $cm));
        [$from, $to] = $this->attendance->bsMonthRange($year, $month) ?? abort(422, __('That month is outside the supported calendar.'));

        $records = StaffAttendance::whereBetween('date', [$from->toDateString(), $to->toDateString()])->get()->groupBy('staff_id');
        $rows = StaffMember::orderBy('name')->get()->map(function (StaffMember $s) use ($records) {
            $mine = $records->get($s->id, collect());
            $count = fn (AttendanceStatus $st) => $mine->filter(fn ($r) => $r->status === $st)->count();
            $marked = $mine->count();
            $attended = $mine->filter(fn ($r) => $r->status->attended())->count();

            return ['name' => $s->name, 'designation' => $s->designation, 'present' => $count(AttendanceStatus::Present), 'late' => $count(AttendanceStatus::Late),
                'absent' => $count(AttendanceStatus::Absent), 'leave' => $count(AttendanceStatus::Leave), 'marked' => $marked,
                'percent' => $marked ? round($attended / $marked * 100, 1) : null];
        })->values();
        $label = AttendanceService::BS_MONTHS[$month].' '.$year;

        if ($request->boolean('export')) {
            return Csv::download("staff-attendance-{$year}-{$month}.csv", ['name', 'designation', 'present', 'late', 'absent', 'leave', 'days_marked', 'attendance_percent'],
                fn (callable $write) => $rows->each(fn ($r) => $write([$r['name'], $r['designation'], $r['present'], $r['late'], $r['absent'], $r['leave'], $r['marked'], $r['percent']])));
        }

        return view('admin.attendance.staff.report', ['rows' => $rows, 'label' => $label, 'year' => $year, 'month' => $month, 'schoolDays' => count(array_filter(
            iterator_to_array(CarbonPeriod::create($from, $to->min(today()))), fn ($d) => ! $this->attendance->holidayOn($d)))]);
    }
}
