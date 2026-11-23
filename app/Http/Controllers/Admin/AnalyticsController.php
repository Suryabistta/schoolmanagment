<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Services\Analytics\SchoolAnalytics;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** School analytics: attendance, fees, enrollment, results, admissions and app use (school admins). */
class AnalyticsController extends Controller
{
    public function __invoke(Request $request, SchoolAnalytics $analytics): View
    {
        $days = (int) $request->query('days', 30);
        $classId = $request->integer('class') ?: null;
        $analytics->filter($days, $classId);

        return view('admin.analytics', [
            'days' => in_array($days, [30, 90, 180], true) ? $days : 30,
            'classId' => $classId,
            'classes' => module_enabled('students') ? SchoolClass::ordered()->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all() : [],
            'feeRate' => $analytics->feeRateByClass(),
            'atRisk' => $analytics->atRisk(),
            'kpis' => $analytics->kpis(),
            'attendance' => $analytics->attendanceTrend(),
            'absences' => $analytics->absencesBySection(),
            'fees' => $analytics->feeCollection(),
            'enrollment' => $analytics->enrollment(),
            'grades' => $analytics->grades(),
            'admissions' => $analytics->admissions(),
            'app' => $analytics->appAdoption(),
        ]);
    }
}
