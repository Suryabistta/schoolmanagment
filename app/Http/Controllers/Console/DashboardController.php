<?php

namespace App\Http\Controllers\Console;

use App\Enums\SchoolStatus;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolDomain;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $counts = School::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('console.dashboard', [
            'stats' => [
                'Schools' => $counts->sum(),
                'Active' => $counts[SchoolStatus::Active->value] ?? 0,
                'On trial' => $counts[SchoolStatus::Trial->value] ?? 0,
                'Suspended' => $counts[SchoolStatus::Suspended->value] ?? 0,
                'Domains awaiting DNS' => SchoolDomain::whereNull('verified_at')->count(),
            ],
            'recent' => School::with('plan')->latest()->limit(8)->get(),
        ]);
    }
}
