{{-- The fee counter's day (App\Services\Dashboard\RoleDashboard::accountant). Amounts are paisa. --}}
@php($money = fn (int $paisa) => \App\Services\Fees\Money::format($paisa))
<section class="mb-8" aria-labelledby="dash-fees">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="dash-fees" class="text-lg font-semibold text-ink">{{ __('Fees today') }}</h2>
        <a href="{{ route('admin.fees.index') }}" class="btn btn-primary"><x-heroicon-o-banknotes class="size-4" aria-hidden="true" /> {{ __('Collect fees') }}</a>
    </div>
    <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="panel p-4">
            <p class="text-xs text-muted">{{ __('Collected today') }}</p>
            <p class="mt-1 text-xl font-semibold tabular-nums text-ink">{{ $money($counter['collected']) }}</p>
            <p class="mt-1 text-xs text-muted">{{ trans_choice(':count receipt|:count receipts', $counter['receipts'], ['count' => $counter['receipts']]) }} · {{ __('by you: :amount', ['amount' => $money($counter['mine'])]) }}</p>
        </div>
        <a href="{{ route('admin.fees.receipts.index', ['state' => 'pending']) }}" class="panel block p-4 hover:border-link">
            <p class="text-xs text-muted">{{ __('Bank deposits waiting for approval') }}</p>
            <p class="mt-1 text-xl font-semibold tabular-nums text-ink">{{ $counter['pendingDeposits'] }}</p>
        </a>
        <a href="{{ route('admin.fees.reports.dues') }}" class="panel block p-4 hover:border-link">
            <p class="text-xs text-muted">{{ __('Dues still to collect') }}</p>
            <p class="mt-1 text-xl font-semibold tabular-nums text-ink">{{ $money($counter['outstanding']) }}</p>
            <p class="mt-1 text-xs text-muted">{{ trans_choice(':count student owes|:count students owe', $counter['studentsOwing'], ['count' => $counter['studentsOwing']]) }}</p>
        </a>
        <a href="{{ route('admin.fees.reports.dues') }}" class="panel block p-4 hover:border-link">
            <p class="text-xs text-muted">{{ __('Past the due date') }}</p>
            <p @class(['mt-1 text-xl font-semibold tabular-nums', 'text-red-700' => $counter['overdue'] > 0, 'text-ink' => $counter['overdue'] === 0])>{{ $money($counter['overdue']) }}</p>
        </a>
    </div>
</section>
