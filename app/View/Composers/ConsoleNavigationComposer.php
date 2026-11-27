<?php

namespace App\View\Composers;

use App\Enums\SchoolStatus;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The platform console's sidebar (layouts/console.blade.php): its links, which one is current, and the
 * number of schools in each status for the quick filters under "Schools".
 */
class ConsoleNavigationComposer
{
    public function __construct(private Request $request) {}

    public function compose(View $view): void
    {
        $view->with('consoleNav', $this->items());
    }

    /**
     * @return list<array{label: string, url: string, icon: string, active: bool, count?: int, children?: list<array{label: string, url: string, active: bool, count: int}>}>
     */
    private function items(): array
    {
        $counts = School::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        // A status filter on the schools list is its own sub-item; every other schools page belongs to "Schools".
        $filter = $this->request->routeIs('console.schools.index') ? SchoolStatus::tryFrom((string) $this->request->query('status')) : null;

        return [
            ['label' => __('Overview'), 'url' => route('console.dashboard'), 'icon' => 'home', 'active' => $this->request->routeIs('console.dashboard')],
            [
                'label' => __('Schools'),
                'url' => route('console.schools.index'),
                'icon' => 'building-library',
                'active' => $this->request->routeIs('console.schools.*') && $filter === null,
                'count' => (int) $counts->sum(),
                'children' => array_map(fn (SchoolStatus $status): array => [
                    'label' => $status->label(),
                    'url' => route('console.schools.index', ['status' => $status->value]),
                    'active' => $filter === $status,
                    'count' => (int) ($counts[$status->value] ?? 0),
                ], SchoolStatus::cases()),
            ],
            ['label' => __('Announcements'), 'url' => route('console.announcements.index'), 'icon' => 'megaphone', 'active' => $this->request->routeIs('console.announcements.*')],
            ['label' => __('Account security'), 'url' => route('console.two-factor.show'), 'icon' => 'shield-check', 'active' => $this->request->routeIs('console.two-factor.*')],
        ];
    }
}
