<?php

namespace App\Services\Analytics;

use App\Enums\SchoolStatus;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolInvoice;
use App\Models\Student;
use App\Services\ModuleManager;
use App\Tenancy\SchoolScope;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;

/** Platform-wide numbers for the console (cross-school by design: platform owners only). */
class PlatformAnalytics
{
    public function __construct(private ModuleManager $modules) {}

    public function all(): array
    {
        return Cache::remember('platform:analytics:'.now()->format('Y-m-d-H'), 600, fn () => [
            'growth' => $this->growth(),
            'revenue' => $this->revenue(),
            'modules' => $this->moduleUsage(),
            'app' => $this->appUse(),
        ]);
    }

    /** @return array{labels: list<string>, values: list<int>} new schools per month, last 12 months */
    private function growth(): array
    {
        $start = today()->startOfMonth()->subMonths(11);
        $by = School::withTrashed()->where('created_at', '>=', $start)->get(['created_at'])->groupBy(fn ($s) => $s->created_at->format('Y-m'))->map->count();
        $months = collect(CarbonPeriod::create($start, '1 month', today()->startOfMonth()));

        return ['labels' => $months->map->format('M y')->all(), 'values' => $months->map(fn ($m) => $by[$m->format('Y-m')] ?? 0)->all()];
    }

    /** Paid invoice amounts per month (rupees), last 12 months, plus the next 12 months' expected yearly run-rate. */
    private function revenue(): array
    {
        $start = today()->startOfMonth()->subMonths(11);
        $by = SchoolInvoice::where('status', 'paid')->where('paid_on', '>=', $start)->get(['paid_on', 'amount'])
            ->groupBy(fn ($i) => $i->paid_on->format('Y-m'))->map->sum('amount');
        $months = collect(CarbonPeriod::create($start, '1 month', today()->startOfMonth()));
        $runRate = School::where('status', SchoolStatus::Active)->with('plan')->get()
            ->sum(fn ($s) => $s->plan ? ($s->plan->billing_cycle === 'monthly' ? $s->plan->price_npr * 12 : $s->plan->price_npr) : 0);

        return [
            'labels' => $months->map->format('M y')->all(),
            'values' => $months->map(fn ($m) => round(($by[$m->format('Y-m')] ?? 0) / 100, 2))->all(),
            'run_rate' => $runRate,
            'unpaid' => (int) SchoolInvoice::unpaid()->sum('amount'),
        ];
    }

    /** How many open schools use each module (most used first). */
    private function moduleUsage(): array
    {
        $schools = School::with(['plan', 'moduleOverrides'])->whereNotIn('status', [SchoolStatus::Suspended, SchoolStatus::Closed])->get();
        $catalogue = collect($this->modules->catalogue())->reject(fn ($m) => ($m['core'] ?? false) || ($m['available'] ?? true) === false);
        $counts = $catalogue->map(fn ($m, $key) => $schools->filter(fn ($s) => in_array($key, $this->modules->resolve($s), true))->count())
            ->sortDesc()->take(15);

        return [
            'labels' => $counts->keys()->map(fn ($k) => $catalogue[$k]['name'])->values()->all(),
            'values' => $counts->values()->all(),
            'schools' => $schools->count(),
        ];
    }

    private function appUse(): array
    {
        return [
            'guardians' => Guardian::withoutGlobalScope(SchoolScope::class)->count(),
            'guardians_with_pin' => Guardian::withoutGlobalScope(SchoolScope::class)->whereNotNull('app_pin')->count(),
            'guardians_active_30d' => Guardian::withoutGlobalScope(SchoolScope::class)->where('last_app_login_at', '>=', now()->subDays(30))->count(),
            'students' => Student::withoutGlobalScope(SchoolScope::class)->where('status', 'active')->count(),
        ];
    }
}
