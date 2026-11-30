{{-- Shown while a gateway offered on these pages is in sandbox (test) mode; never on the live site, where sandbox gateways are not offered. --}}
@if (! empty($testGateways))
    <div role="alert" class="mb-6 rounded-(--radius-control) border-2 border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
        <strong class="block font-extrabold uppercase tracking-wider">{{ __('TEST MODE') }}</strong>
        {{ __(':gateways is in test mode. Payments made here are test payments: no real money is collected and they do not pay the school fee.', ['gateways' => implode(', ', $testGateways)]) }}
    </div>
@endif
