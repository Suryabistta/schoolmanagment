<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AttendanceStatus;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\StudentAttendance;
use App\Services\Attendance\AttendanceService;
use App\Services\Dashboard\RoleDashboard;
use App\Services\Dashboard\SchoolOverview;
use App\Services\Fees\Money;
use App\Services\Mobile\PortalAccess;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * School admins in the app: the dashboard's headline figures and the school's attendance on a day.
 * The figures come from the same services as the web dashboard (App\Http\Controllers\Admin\DashboardController),
 * behind the same permissions. People: PortalAdminPeopleController; inquiries and notices: PortalAdminInboxController.
 */
class PortalAdminController extends ApiController
{
    /** Modules with admin screens in the app that are not in PortalAccess::FEATURES. */
    private const ADMIN_MODULES = ['staff', 'admissions'];

    public function __construct(private PortalAccess $access) {}

    /** Headline figures, the two charts and what needs attention. A figure is null when its module is off. */
    public function home(Request $request, SchoolOverview $overview, RoleDashboard $panels, ModuleManager $modules): JsonResponse
    {
        $user = $this->access->admin($request);
        abort_unless($user->can('manage-settings'), 403, 'Only school admins can see this.');
        $managesFees = $user->can('manage-fees');

        $students = $overview->students();
        $attendance = $overview->attendance();
        $fees = $managesFees ? $overview->fees() : null;
        $dues = $managesFees ? $overview->dues() : null;
        $attendanceTrend = $overview->attendanceTrend();
        $feeTrend = $managesFees ? $overview->feeTrend() : null;

        return response()->json(['data' => [
            'students' => $students ? [
                'active' => $students['active'],
                'admitted_this_year' => $students['admittedThisYear'],
                'year' => $students['year'],
                'girls' => $students['girls'],
                'boys' => $students['boys'],
            ] : null,
            'attendance' => $attendance ? [
                'holiday' => $attendance['holiday'],
                'percent' => $attendance['percent'],
                'present' => $attendance['present'],
                'marked' => $attendance['marked'],
                'sections' => $attendance['sections'],
                'sections_marked' => $attendance['sectionsMarked'],
                'change' => $attendance['change'],
                'trend' => $attendance['trend'],
            ] : null,
            'fees' => $fees ? [
                'today' => Money::whole($fees['today']),
                'receipts' => $fees['receipts'],
                'month' => Money::whole($fees['month']),
                'month_label' => $fees['monthLabel'],
            ] : null,
            'dues' => $dues ? [
                'outstanding' => Money::whole($dues['outstanding']),
                'overdue' => Money::whole($dues['overdue']),
                'students_owing' => $dues['studentsOwing'],
                'collected_percent' => $dues['collectedPercent'],
            ] : null,
            'attendance_trend' => $attendanceTrend ? ['labels' => $attendanceTrend['labels'], 'values' => $attendanceTrend['values']] : null,
            'fee_trend' => $feeTrend ? [
                'labels' => $feeTrend['labels'],
                'values' => $feeTrend['values'],
                'total' => Money::whole($feeTrend['total']),
            ] : null,
            'attention' => collect($panels->needsAttention($user))
                ->map(fn (array $item) => ['key' => $item['key'], 'label' => $item['label'], 'count' => $item['count']])
                ->values(),
            // Admin areas the portal `features` list leaves out, so the app can hide the ones the school doesn't use.
            'modules' => array_values(array_filter(self::ADMIN_MODULES, fn (string $module) => $modules->enabled($module))),
        ]], options: JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * Student attendance across the school on a day (?date=Y-m-d, default today; not in the future): totals and
     * one row per section of that day's academic year that has active students, in class order.
     */
    public function attendance(Request $request, AttendanceService $attendance, Roster $roster): JsonResponse
    {
        $user = $this->access->admin($request);
        $this->access->requireModule('attendance');
        abort_unless($user->can('view-students'), 403, 'Only school admins can see this.');
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);

        $date = $request->filled('date') ? Carbon::createFromFormat('!Y-m-d', $request->string('date')->toString()) : today();
        $year = $attendance->yearFor($date);
        $sizes = $year
            ? Enrollment::inYear($year)->whereHas('student', fn ($q) => $q->active())
                ->toBase()->selectRaw('section_id, COUNT(*) as total')->groupBy('section_id')->pluck('total', 'section_id')
            : collect();
        $sections = $roster->sectionsFor($user, $year)->filter(fn (Section $section) => $sizes->has($section->id))->values();
        $counts = StudentAttendance::whereDate('date', $date->toDateString())->whereIn('section_id', $sections->pluck('id'))
            ->toBase()->selectRaw('section_id, status, COUNT(*) as total')->groupBy('section_id', 'status')->get()
            ->groupBy('section_id');

        $rows = $sections->map(function (Section $section) use ($sizes, $counts) {
            $byStatus = collect($counts->get($section->id, []))->mapWithKeys(fn ($row) => [$row->status => (int) $row->total]);

            return [
                'id' => $section->id,
                'name' => $section->label(),
                'students' => (int) $sizes[$section->id],
                'marked' => (int) $byStatus->sum(),
                ...$this->statusCounts($byStatus->all()),
            ];
        });
        $totals = ['students' => (int) $rows->sum('students'), 'marked' => (int) $rows->sum('marked')];
        foreach (AttendanceStatus::cases() as $status) {
            $totals[$status->value] = (int) $rows->sum($status->value);
        }

        return response()->json(['data' => [
            'date' => $date->toDateString(),
            'date_bs' => NepaliDate::bs($date, 'Y-m-d'),
            'holiday' => $attendance->holidayOn($date),
            'totals' => [
                ...$totals,
                'percent' => $totals['marked'] > 0 ? round(($totals['present'] + $totals['late']) / $totals['marked'] * 100, 1) : null,
            ],
            'sections' => $rows->values(),
        ]], options: JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * @param  array<string, int>  $byStatus  status value => records
     * @return array{present: int, absent: int, late: int, leave: int}
     */
    private function statusCounts(array $byStatus): array
    {
        $counts = [];
        foreach (AttendanceStatus::cases() as $status) {
            $counts[$status->value] = $byStatus[$status->value] ?? 0;
        }

        return $counts;
    }
}
