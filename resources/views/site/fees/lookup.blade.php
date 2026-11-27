@extends('layouts.site')

@section('title', __('Pay School Fees Online'))

@section('content')
    <div class="bg-surface py-10 sm:py-16">
        <div class="container-site max-w-xl">
            <div class="text-center mb-8">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand">
                    <x-heroicon-o-credit-card class="size-4" aria-hidden="true" />
                    {{ __('Student Self-Service') }}
                </span>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ __('Pay School Fees Online') }}</h1>
                <p class="mt-2 text-sm text-muted">
                    {{ __('Look up your student fee dues securely using your Admission Number and Date of Birth or Guardian Phone.') }}
                </p>
            </div>

            @include('site.fees._test-mode')

            @if (session('info'))
                <div class="mb-6 rounded-(--radius-control) border border-sky-200 bg-sky-50 p-4 text-sm text-sky-800" role="status">
                    {{ session('info') }}
                </div>
            @endif

            <div class="rounded-(--radius-card) border border-line bg-white p-6 sm:p-8 shadow-(--shadow-card)">
                <form method="POST" action="{{ route('fees.pay.lookup') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="admission_no" class="form-label text-sm font-semibold text-ink">
                            {{ __('Admission Number') }} <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="admission_no" name="admission_no" value="{{ old('admission_no') }}"
                               placeholder="e.g. 2083-0001" class="form-input font-mono text-base" required autofocus>
                        <p class="mt-1 text-xs text-muted">{{ __('Found on student ID cards, previous fee receipts, or report cards.') }}</p>
                        @error('admission_no') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="border-t border-line pt-4">
                        <span class="block text-xs font-semibold uppercase tracking-wider text-muted mb-3">{{ __('Verification (Provide either DOB or Phone)') }}</span>

                        <div class="space-y-4">
                            <div>
                                <label for="date_of_birth" class="form-label text-xs font-medium text-ink">{{ __('Date of Birth (AD)') }}</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-input">
                            </div>

                            <div class="relative flex items-center justify-center">
                                <div class="border-t border-line w-full"></div>
                                <span class="bg-white px-2 text-xs text-muted">{{ __('OR') }}</span>
                                <div class="border-t border-line w-full"></div>
                            </div>

                            <div>
                                <label for="date_of_birth_bs" class="form-label text-xs font-medium text-ink">{{ __('Date of Birth (Bikram Sambat - YYYY-MM-DD)') }}</label>
                                <input type="text" id="date_of_birth_bs" name="date_of_birth_bs" value="{{ old('date_of_birth_bs') }}"
                                       placeholder="e.g. 2070-05-15" class="form-input font-mono">
                            </div>

                            <div class="relative flex items-center justify-center">
                                <div class="border-t border-line w-full"></div>
                                <span class="bg-white px-2 text-xs text-muted">{{ __('OR') }}</span>
                                <div class="border-t border-line w-full"></div>
                            </div>

                            <div>
                                <label for="phone" class="form-label text-xs font-medium text-ink">{{ __('Registered Guardian Phone Number') }}</label>
                                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}"
                                       placeholder="{{ __('e.g. 98XXXXXXXX') }}" class="form-input">
                            </div>
                        </div>
                        @error('date_of_birth') <p class="form-error mt-2">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="btn btn-primary w-full py-3 text-base">
                            <span>{{ __('Check Fee Dues') }}</span>
                            <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                </form>
            </div>

            <div class="mt-6 text-center text-xs text-muted">
                {{ __('Need help or experiencing issues? Contact school administration directly at') }}
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone'] ?? '') }}" class="text-link hover:underline">{{ $site['phone'] }}</a>.
            </div>
        </div>
    </div>
@endsection
