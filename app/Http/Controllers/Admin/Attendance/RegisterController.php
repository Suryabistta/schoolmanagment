<?php

namespace App\Http\Controllers\Admin\Attendance;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Services\Attendance\AttendanceService;
use App\Services\AuditLogger;
use App\Services\SchoolManagement\Roster;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Monthly attendance register per section for a Bikram Sambat month, plus CSV export. */
class RegisterController extends Controller
{
    public function __construct(private AttendanceService $attendance, private Roster $roster, private AuditLogger $audit) {}

    public function show(Request $request): View
    {
        [$section, $bsYear, $bsMonth] = $this->params($request);

        return view('admin.attendance.register.show', [
            'sections' => $this->roster->sectionsFor($request->user()),
            'section' => $section,
            'bsYear' => $bsYear,
            'bsMonth' => $bsMonth,
            'months' => AttendanceService::BS_MONTHS,
            'register' => $section ? $this->attendance->register($section, $bsYear, $bsMonth) : null,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$section, $bsYear, $bsMonth] = $this->params($request);
        abort_unless($section, 404);
        $register = $this->attendance->register($section, $bsYear, $bsMonth) ?? abort(404);
        $this->audit->log('attendance.exported', $section, ['bs_month' => sprintf('%04d-%02d', $bsYear, $bsMonth)]);

        $header = ['roll_no', 'admission_no', 'name'];
        foreach ($register['days'] as $day) {
            $header[] = sprintf('%04d-%02d-%02d', $bsYear, $bsMonth, $day['bs_day']);
        }
        array_push($header, 'present', 'late', 'absent', 'leave');

        $name = sprintf('attendance-%s-%04d-%02d.csv', str($section->label())->slug(), $bsYear, $bsMonth);

        return Csv::download($name, $header, function (callable $write) use ($register) {
            foreach ($register['rows'] as $row) {
                $student = $row['enrollment']->student;
                $line = [$row['enrollment']->roll_no, $student->admission_no, $student->fullName()];
                foreach ($register['days'] as $day) {
                    $status = $row['cells'][$day['date']->toDateString()];
                    $line[] = $status?->code() ?? ($day['holiday'] ? 'H' : '');
                }
                $t = $row['totals'];
                array_push($line, $t[AttendanceStatus::Present->value], $t[AttendanceStatus::Late->value], $t[AttendanceStatus::Absent->value], $t[AttendanceStatus::Leave->value]);
                $write($line);
            }
        });
    }

    /** @return array{0: ?Section, 1: int, 2: int} */
    private function params(Request $request): array
    {
        [$curY, $curM] = $this->attendance->currentBsMonth();
        $data = $request->validate([
            'section' => ['nullable', 'integer'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $section = null;
        if (! empty($data['section'])) {
            $section = Section::with('schoolClass')->findOrFail($data['section']);
            abort_unless($this->attendance->canView($request->user(), $section), 403);
        }

        return [$section, (int) ($data['year'] ?? $curY), (int) ($data['month'] ?? $curM)];
    }
}
