{{-- Sub-navigation tabs for the Fees module --}}
@php
    $tabs = [
        ['Counter collect', 'admin.fees.index', 'manage-fees'],
        ['Receipts', 'admin.fees.receipts.index', 'manage-fees'],
        ['Invoices', 'admin.fees.invoices.index', 'manage-fees'],
        ['One-off charges', 'admin.fees.charges.index', 'manage-fees'],
        ['Fee structure', 'admin.fees.structures.edit', 'manage-fees'],
        ['Discounts', 'admin.fees.discounts.index', 'manage-fees'],
        ['Fee heads', 'admin.fees.heads.index', 'manage-fees'],
        ['Outstanding dues', 'admin.fees.reports.dues', 'manage-fees'],
        ['Collection report', 'admin.fees.reports.collection', 'manage-fees'],
        ['Cash book', 'admin.fees.reports.cash-book', 'manage-fees'],
        ['Settings & gateways', 'admin.fees.settings.edit', 'administer-fees'],
    ];
@endphp
<nav class="mb-6 flex flex-wrap gap-1 border-b border-line" aria-label="Fees Navigation">
    @foreach ($tabs as [$label, $route, $ability])
        @can($ability)
            @php
                $active = request()->routeIs($route) || (
                    request()->routeIs(str_replace(['.index', '.edit'], '.*', $route)) &&
                    ! in_array($route, ['admin.fees.index', 'admin.fees.receipts.index', 'admin.fees.invoices.index', 'admin.fees.charges.index'], true)
                );
                if ($route === 'admin.fees.index' && request()->routeIs('admin.fees.collect*')) {
                    $active = true;
                }
            @endphp
            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
               @class([
                   '-mb-px border-b-2 px-3 py-2 text-sm font-medium',
                   'border-brand text-ink' => $active,
                   'border-transparent text-muted hover:text-ink' => ! $active,
               ])>{{ $label }}</a>
        @endcan
    @endforeach
</nav>
