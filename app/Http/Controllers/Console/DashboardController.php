<?php

namespace App\Http\Controllers\Console;

use App\Enums\SchoolStatus;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolDomain;
use App\Models\SchoolInvoice;
use App\Services\Analytics\PlatformAnalytics;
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
                'Closed' => $counts[SchoolStatus::Closed->value] ?? 0,
                'Domains awaiting DNS' => SchoolDomain::whereNull('verified_at')->count(),
                'Unpaid invoices' => SchoolInvoice::unpaid()->count(),
                'Overdue invoices' => SchoolInvoice::unpaid()->whereDate('due_on', '<', today())->count(),
                'Trials ending in 7 days' => School::where('status', SchoolStatus::Trial)->whereBetween('trial_ends_at', [today(), today()->addDays(7)])->count(),
            ],
            'recent' => School::with('plan', 'primaryDomain')->latest()->limit(8)->get(),
            'analytics' => app(PlatformAnalytics::class)->all(),
        ]);
    }
}
