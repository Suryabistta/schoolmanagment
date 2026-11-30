<?php

namespace App\Http\Controllers\Admin\Attendance;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Services\Attendance\AttendanceService;
use App\Services\AuditLogger;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Per-school holiday calendar (Saturdays are always off and need no entry). */
class HolidayController extends Controller
{
    public function __construct(private AttendanceService $attendance, private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        [$curY] = $this->attendance->currentBsMonth();
        $bsYear = (int) $request->integer('year', $curY);
        $from = $this->attendance->bsMonthRange($bsYear, 1)[0] ?? abort(404);
        $to = $this->attendance->bsMonthRange($bsYear, 12)[1] ?? abort(404);

        return view('admin.attendance.holidays.index', [
            'bsYear' => $bsYear,
            'holidays' => Holiday::where('date', '>=', $from->toDateString())->where('date', '<', $to->copy()->addDay()->toDateString())->orderBy('date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (filled($bs = trim((string) $request->input('date_bs')))) {
            $request->merge(['date' => NepaliDate::toAd($bs)?->toDateString() ?? 'invalid BS date']);
        }
        $data = $request->validate([
            'date' => ['required', 'date', function (string $attribute, mixed $value, \Closure $fail) {
                if (strtotime((string) $value) && Holiday::whereDate('date', Carbon::parse($value)->toDateString())->exists()) {
                    $fail(__('That day is already a holiday.'));
                }
            }],
            'title' => ['required', 'string', 'max:150'],
        ], [
            'date.date' => __('Enter a valid date. BS dates are written YYYY-MM-DD, e.g. 2083-06-24.'),
        ]);
        $data['date'] = Carbon::parse($data['date'])->toDateString();

        $holiday = Holiday::create($data);
        $this->audit->log('holiday.created', $holiday, ['date' => $data['date'], 'title' => $data['title']]);

        return back()->with('success', __('Holiday added for :date.', ['date' => NepaliDate::format($holiday->date)]));
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();
        $this->audit->log('holiday.deleted', $holiday, ['date' => $holiday->date->toDateString(), 'title' => $holiday->title]);

        return back()->with('success', 'Holiday removed.');
    }
}
