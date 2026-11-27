{{-- Fees card on the student profile. Expects $student and $summary from PaymentService::summary(); shown only to staff who collect fees. --}}
<section class="panel p-5" aria-labelledby="h-student-fees">
    <h2 id="h-student-fees" class="mb-3 font-semibold text-ink">{{ __('Fees') }}</h2>
    <dl class="space-y-2 text-sm">
        <div class="flex items-baseline justify-between gap-3">
            <dt class="text-muted">{{ __('Dues now') }}</dt>
            <dd @class(['font-bold', 'text-amber-700' => $summary['due'] > 0, 'text-emerald-700' => $summary['due'] === 0])>
                {{ $summary['due'] > 0 ? \App\Services\Fees\Money::format($summary['due']) : __('Paid up') }}
            </dd>
        </div>
        @if ($summary['advance'] > 0)
            <div class="flex items-baseline justify-between gap-3">
                <dt class="text-muted">{{ __('Advance held') }}</dt>
                <dd class="font-bold text-violet-800">{{ \App\Services\Fees\Money::format($summary['advance']) }}</dd>
            </div>
        @endif
        <div class="flex items-baseline justify-between gap-3">
            <dt class="text-muted">{{ __('Last payment') }}</dt>
            <dd class="text-right text-ink">
                @if ($summary['last_payment'])
                    <a href="{{ route('admin.fees.receipts.show', $summary['last_payment']) }}" class="text-link hover:underline">{{ \App\Services\Fees\Money::format($summary['last_payment']->amount) }}</a>
                    <span class="block text-xs text-muted">{{ \App\Support\NepaliDate::format($summary['last_payment']->paid_on) }}</span>
                @else
                    <span class="text-muted">{{ __('None yet') }}</span>
                @endif
            </dd>
        </div>
    </dl>
    <a href="{{ route('admin.fees.collect', $student) }}" class="btn btn-primary mt-4 w-full">
        <x-heroicon-o-banknotes class="size-4" aria-hidden="true" />
        <span>{{ __('Collect fee') }}</span>
    </a>
</section>
