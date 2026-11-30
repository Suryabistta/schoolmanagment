@extends('layouts.site')

@section('title', __('Verify staff ID'))

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <div class="bg-surface py-10 sm:py-16">
        <div class="container-site max-w-md">
            @if ($forged)
                <div class="rounded-(--radius-card) border-2 border-red-300 bg-red-50 p-6 text-center">
                    <p class="text-4xl" aria-hidden="true">✕</p>
                    <h1 class="mt-2 text-xl font-bold text-red-800">{{ __('Not a valid school ID') }}</h1>
                    <p class="mt-2 text-sm text-red-700">{{ __('This code was not issued by the school, or it has been changed. Check with the office.') }}</p>
                </div>
            @else
                <div @class([
                    'rounded-(--radius-card) border-2 bg-white p-6 shadow-(--shadow-card)',
                    'border-green-400' => $valid,
                    'border-red-300' => ! $valid,
                ])>
                    <div @class([
                        'mb-5 rounded-lg px-4 py-2 text-center text-sm font-bold uppercase tracking-wide',
                        'bg-green-100 text-green-800' => $valid,
                        'bg-red-100 text-red-800' => ! $valid,
                    ])>
                        {{-- Not why (on leave, left): the guard only needs to know the card is not valid now. --}}
                        {{ $valid ? __('Current staff member') : __('Not currently working here') }}
                    </div>
                    <div class="flex items-center gap-4">
                        @if ($photo)
                            <img src="{{ $photo }}" alt="" class="h-24 w-20 rounded-lg border border-line object-cover">
                        @else
                            <div class="flex h-24 w-20 items-center justify-center rounded-lg bg-surface text-2xl font-bold text-muted">{{ mb_substr($staff->name, 0, 1) }}</div>
                        @endif
                        <div class="min-w-0">
                            <h1 class="text-xl font-bold text-ink">{{ $staff->name }}</h1>
                            @if ($staff->designation)<p class="text-sm text-ink">{{ $staff->designation }}</p>@endif
                            @if ($staff->department)<p class="text-xs text-muted">{{ $staff->department }}</p>@endif
                            <p class="text-xs text-muted">{{ $site['school_name'] }}</p>
                        </div>
                    </div>
                </div>
                <p class="mt-4 text-center text-xs text-muted">{{ __('Checked :time', ['time' => \App\Support\NepaliDate::format(now(), 'both')]) }}</p>
            @endif
        </div>
    </div>
@endsection
