@extends('layouts.site')

@section('title', __('Verify student ID'))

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
                    <p class="mt-2 text-sm text-red-700">{{ __('This code was not issued by the school, or it has been changed. Check the student with the office.') }}</p>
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
                        {{ $valid ? __('Valid student · :year', ['year' => $enrollment->academicYear?->name]) : __('Not a current student') }}
                    </div>

                    <div class="flex items-center gap-4">
                        @if ($photoUrl = $student->signedPhotoUrl())
                            <img src="{{ $photoUrl }}" alt="" class="h-24 w-20 rounded-lg border border-line object-cover">
                        @else
                            <div class="flex h-24 w-20 items-center justify-center rounded-lg bg-surface text-2xl font-bold text-muted">{{ mb_substr($student->first_name, 0, 1) }}</div>
                        @endif
                        <div class="min-w-0">
                            <h1 class="text-xl font-bold text-ink">{{ $student->fullName() }}</h1>
                            @if ($student->name_np)<p class="text-ink">{{ $student->name_np }}</p>@endif
                            <p class="mt-1 text-sm text-muted">{{ $enrollment->section?->label() ?? '—' }}</p>
                            <p class="text-xs text-muted">{{ $site['school_name'] }}</p>
                        </div>
                    </div>

                    {{-- Yes or no only: the reason (may be medical) and who collects the student stay in the admin panel. --}}
                    @if ($gatePass)
                        <div @class([
                            'mt-5 rounded-lg border p-3 text-sm',
                            'border-amber-300 bg-amber-50 text-amber-900' => $gatePass['active'],
                            'border-line bg-surface text-muted' => ! $gatePass['active'],
                        ])>
                            @if (! $gatePass['active'])
                                {{ __('Gate pass today: no') }}
                            @elseif ($gatePass['until'])
                                <b>{{ __('Gate pass today: yes, until :time', ['time' => $gatePass['until']]) }}</b>
                            @else
                                <b>{{ __('Gate pass today: yes') }}</b>
                            @endif
                        </div>
                    @endif

                    @auth
                        @can('manage-outpass')
                            <a href="{{ route('admin.outpass.index', ['search' => $student->admission_no]) }}" class="mt-5 block text-center text-sm font-semibold text-primary">{{ __('Open gate passes') }} →</a>
                        @endcan
                    @endauth
                </div>
                <p class="mt-4 text-center text-xs text-muted">{{ __('Checked :time', ['time' => \App\Support\NepaliDate::format(now(), 'both')]) }}</p>
            @endif
        </div>
    </div>
@endsection
