@extends('layouts.site')

@section('title', __('Confirming Your Payment'))

@section('content')
    <div class="bg-surface py-10 sm:py-16">
        <div class="container-site max-w-lg">
            @if ($online->isTest())
                <div role="alert" class="mb-6 rounded-(--radius-control) border-2 border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                    <strong class="block font-extrabold uppercase tracking-wider">{{ __('TEST MODE') }}</strong>
                    {{ __('This is a test payment: no real money is collected.') }}
                </div>
            @endif

            <div class="rounded-(--radius-card) border border-line bg-white p-6 sm:p-8 shadow-(--shadow-card) text-center">
                <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-sky-50 text-sky-700">
                    <x-heroicon-o-clock class="size-8" aria-hidden="true" />
                </div>

                <h1 class="mt-4 text-2xl font-bold text-ink">{{ __('We\'re confirming your payment') }}</h1>
                @if ($online->status === 'review')
                    <p class="mt-2 text-sm text-muted">
                        {{ __('The school office needs to check this payment before a receipt is issued. Please do not pay again; the school will contact you.') }}
                    </p>
                @else
                    <p class="mt-2 text-sm text-muted">
                        {{ __(':gateway has not confirmed this payment yet. This usually takes a few minutes. Please do not pay again: we keep checking, and the receipt appears here once it is confirmed.', ['gateway' => $online->gateway === 'khalti' ? 'Khalti' : 'eSewa']) }}
                    </p>
                @endif

                <p class="mt-3 font-mono text-xs text-muted">{{ __('Transaction Reference:') }} {{ $online->transaction_uuid }}</p>
                <p class="mt-1 text-xs text-muted">{{ __('Amount:') }} {{ \App\Services\Fees\Money::format($online->amount) }}</p>

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center">
                    <a href="{{ route('fees.pay.status', ['uuid' => $online->transaction_uuid]) }}" class="btn btn-primary">
                        <span>{{ __('Check again') }}</span>
                        <x-heroicon-o-arrow-path class="size-4" aria-hidden="true" />
                    </a>
                    <a href="{{ route('home') }}" class="btn btn-secondary">{{ __('Return to School Website') }}</a>
                </div>

                <p class="mt-6 text-xs text-muted">
                    {{ __('Keep this reference. If money was deducted and no receipt appears within a day, contact the school office with it.') }}
                </p>
            </div>
        </div>
    </div>
@endsection
