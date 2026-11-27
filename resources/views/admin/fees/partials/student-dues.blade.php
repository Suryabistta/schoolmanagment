{{-- Fees card on the student profile. Expects $student and $summary from PaymentService::summary(); shown only to staff who collect fees. --}}
<section class="card p-5" aria-labelledby="h-student-fees">
    <h2 id="h-student-fees" class="card-title mb-3">{{ __('Fees') }}</h2>
    <dl class="divide-y divide-line-soft text-sm">
        <div class="flex items-baseline justify-between gap-3 py-2 first:pt-0">
            <dt class="text-muted">{{ __('Dues now') }}</dt>
            <dd>
                @if ($summary['due'] > 0)
                    <span class="font-semibold tabular-nums text-ink">{{ \App\Services\Fees\Money::format($summary['due']) }}</span>
                @else
                    <span class="badge badge-success">{{ __('Paid up') }}</span>
                @endif
            </dd>
        </div>
        @if ($summary['advance'] > 0)
            <div class="flex items-baseline justify-between gap-3 py-2">
                <dt class="text-muted">{{ __('Advance held') }}</dt>
                <dd class="font-semibold tabular-nums text-ink">{{ \App\Services\Fees\Money::format($summary['advance']) }}</dd>
            </div>
        @endif
        <div class="flex items-baseline justify-between gap-3 py-2">
            <dt class="text-muted">{{ __('Last payment') }}</dt>
            <dd class="text-right text-ink">
                @if ($summary['last_payment'])
                    <a href="{{ route('admin.fees.receipts.show', $summary['last_payment']) }}" class="link-action tabular-nums">{{ \App\Services\Fees\Money::format($summary['last_payment']->amount) }}</a>
                    <span class="block text-xs text-muted">{{ \App\Support\NepaliDate::format($summary['last_payment']->paid_on) }}</span>
                @else
                    <span class="text-muted">{{ __('None yet') }}</span>
                @endif
            </dd>
        </div>
    </dl>
    <a href="{{ route('admin.fees.collect', $student) }}" class="btn btn-primary mt-4 w-full">
        <x-heroicon-o-banknotes class="size-4" aria-hidden="true" /> {{ __('Collect fee') }}
    </a>
</section>
