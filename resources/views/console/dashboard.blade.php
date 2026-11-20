@extends('layouts.console')

@section('title', 'Overview')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Overview</h1>
        <a href="{{ route('console.schools.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add a school</a>
    </div>

    <dl class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-5">
        @foreach ($stats as $label => $value)
            <div class="panel p-4">
                <dt class="text-sm text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-2xl font-semibold text-ink tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <h2 class="mt-10 text-lg font-semibold text-ink">Recently added schools</h2>
    @include('console.schools.table', ['schools' => $recent])
@endsection
