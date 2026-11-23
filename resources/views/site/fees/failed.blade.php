@extends('layouts.site')

@section('title', __('Payment Failed'))

@section('content')
    <div class="bg-surface py-10 sm:py-16">
        <div class="container-site max-w-lg">
            <div class="rounded-(--radius-card) border border-line bg-white p-6 sm:p-8 shadow-(--shadow-card) text-center">
                <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                    <x-heroicon-o-x-circle class="size-8" aria-hidden="true" />
                </div>

                <h1 class="mt-4 text-2xl font-bold text-ink">{{ __('Payment Unsuccessful') }}</h1>
                <p class="mt-2 text-sm text-muted">
                    {{ $error ? __($error) : __('The transaction could not be verified or was cancelled.') }}
                </p>

                @if ($ref)
                    <p class="mt-2 font-mono text-xs text-muted">{{ __('Transaction Reference:') }} {{ $ref }}</p>
                @endif

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center">
                    <a href="{{ route('fees.pay.dues') }}" class="btn btn-primary">
                        <span>{{ __('Try Again') }}</span>
                        <x-heroicon-o-arrow-path class="size-4" aria-hidden="true" />
                    </a>
                    <a href="{{ route('fees.pay.show') }}" class="btn btn-secondary">{{ __('Look Up Different Student') }}</a>
                </div>

                <p class="mt-6 text-xs text-muted">
                    {{ __('If funds were deducted from your wallet/account, please allow a few minutes or contact the school office with your reference code.') }}
                </p>
            </div>
        </div>
    </div>
@endsection
