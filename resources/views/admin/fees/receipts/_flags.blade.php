{{-- Badges for a receipt in admin lists: TEST (sandbox gateway, not real money, never counted) and the part kept as advance (paid above the dues). --}}
@if ($receipt->isTest())
    <span class="badge badge-warning font-semibold" title="{{ __('Paid through a gateway\'s sandbox: no real money, left out of every total') }}">{{ __('TEST') }}</span>
@endif
@if ($receipt->hasExcess())
    <span class="badge badge-info" title="{{ __('Paid above the dues: kept as the student\'s advance') }}">{{ __('Advance :amount', ['amount' => \App\Services\Fees\Money::format($receipt->unallocated)]) }}</span>
@endif
