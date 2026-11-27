{{-- Badges for a receipt in admin lists: TEST (sandbox gateway, not real money, never counted) and the part kept as advance (paid above the dues). --}}
@if ($receipt->isTest())
    <span class="inline-flex rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-xs font-bold uppercase text-amber-800" title="Paid through a gateway's sandbox: no real money, left out of every total">TEST</span>
@endif
@if ($receipt->hasExcess())
    <span class="inline-flex rounded-full bg-violet-50 px-2 py-0.5 text-xs font-medium text-violet-800" title="Paid above the dues: kept as the student's advance">Advance {{ \App\Services\Fees\Money::format($receipt->unallocated) }}</span>
@endif
