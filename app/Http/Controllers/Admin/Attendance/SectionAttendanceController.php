<?php

namespace App\Http\Controllers\Admin\Attendance;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\StudentAttendance;
use App\Services\Attendance\AttendanceService;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SectionAttendanceController extends Controller
{
    use ResolvesDate;

    public function __construct(private AttendanceService $attendance, private Roster $roster) {}

    /** Sections the user may see, with how many students are marked on the day. */
    public function index(Request $request): View
    {
        $date = $this->resolveDate($request);
        $sections = $this->roster->sectionsFor($request->user());
        $year = $this->attendance->yearFor($date);

        $marked = StudentAttendance::whereDate('date', $date->toDateString())->whereIn('section_id', $sections->pluck('id'))
            ->selectRaw('section_id, count(*) as total')->groupBy('section_id')->toBase()->pluck('total', 'section_id');
        $sizes = $year ? Enrollment::inYear($year)->whereIn('section_id', $sections->pluck('id'))
            ->whereHas('student', fn ($q) => $q->active())
            ->selectRaw('section_id, count(*) as total')->groupBy('section_id')->toBase()->pluck('total', 'section_id') : collect();

        return view('admin.attendance.sections.index', [
            'date' => $date,
            'holiday' => $this->attendance->holidayOn($date),
            'sections' => $sections,
            'marked' => $marked,
            'sizes' => $sizes,
        ]);
    }

    public function edit(Request $request, Section $section): View
    {
        $user = $request->user();
        abort_unless($this->attendance->canView($user, $section), 403);
        $date = $this->resolveDate($request);
        $year = $this->attendance->yearFor($date);
        $section->loadMissing('schoolClass');

        return view('admin.attendance.sections.edit', [
            'section' => $section,
            'date' => $date,
            'year' => $year,
            'holiday' => $this->attendance->holidayOn($date),
            'enrollments' => $year ? $this->attendance->enrollments($section, $year) : collect(),
            'records' => $this->attendance->recordsFor($section, $date),
            'canMark' => $this->attendance->canMark($user, $section),
            'locked' => $this->attendance->isLocked($date, $user),
            'future' => $date->gt(today()),
            'lockDays' => $this->attendance->lockDays(),
        ]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->attendance->canMark($user, $section), 403);
        $date = $this->resolveDate($request);

        $back = redirect()->route('admin.attendance.sections.edit', [$section, 'date' => $date->toDateString()]);
        if ($date->gt(today())) {
            return $back->with('error', 'Attendance cannot be marked for a future date.');
        }
        if ($this->attendance->isLocked($date, $user)) {
            return $back->with('error', "Attendance older than {$this->attendance->lockDays()} days is locked. Ask a school admin to change it.");
        }
        if ($holiday = $this->attendance->holidayOn($date)) {
            return $back->with('error', "{$holiday} is a holiday; attendance is not taken.");
        }
        $year = $this->attendance->yearFor($date);
        if (! $year) {
            return $back->with('error', 'Set up an academic year first.');
        }

        $data = $request->validate([
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
            'attendance.*.remark' => ['nullable', 'string', 'max:150'],
        ]);

        $result = $this->attendance->saveSection($section, $year, $date, $data['attendance'], $user);

        if (module_enabled('messaging') && setting('sms_absence_enabled', false)) {
            $smsService = app(\App\Services\Sms\SmsService::class);
            $enrollments = $this->attendance->enrollments($section, $year)->keyBy('id');
            foreach ($data['attendance'] as $enrollmentId => $entry) {
                if (($entry['status'] ?? '') === AttendanceStatus::Absent->value) {
                    $enrollment = $enrollments->get((int) $enrollmentId);
                    if ($enrollment?->student) {
                        $smsService->sendAbsenceAlert($enrollment->student, $date);
                    }
                }
            }
        }

        return $back->with('success', "Attendance saved ({$result['created']} new, {$result['changed']} changed).");
    }
}
