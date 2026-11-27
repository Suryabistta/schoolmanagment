@extends('layouts.admin')

@section('title', __('Academic years'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Academic years')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Academic years')" :description="__('Sessions named by their Bikram Sambat year. Exactly one is current; new admissions and class lists use it by default.')">
        <a href="{{ route('admin.academic-years.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a year') }}</a>
    </x-admin.page-header>

    @if ($years->isEmpty())
        <x-admin.empty :title="__('No academic years yet')" :action="route('admin.academic-years.create')" :action-label="__('Add the first year')" icon="calendar">
            {{ __('Add the current session (e.g. 2083) before admitting students.') }}
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Year') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Dates') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Enrollments') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($years as $year)
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.academic-years.edit', $year) }}" class="font-medium text-ink hover:text-brand">{{ $year->name }}</a>
                        @if ($year->is_current)<span class="badge ml-2 bg-emerald-50 text-emerald-800">{{ __('Current') }}</span>@endif
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $year->rangeLabel() }}</td>
                    <td class="px-4 py-3">{{ number_format($year->enrollments_count) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        @unless ($year->is_current)
                            <form method="POST" action="{{ route('admin.academic-years.current', $year) }}" class="inline">
                                @csrf
                                <button type="submit" class="link-action">{{ __('Make current') }}</button>
                            </form>
                            <span class="mx-1.5 text-slate-300">|</span>
                        @endunless
                        <a href="{{ route('admin.academic-years.edit', $year) }}" class="link-action">{{ __('Edit') }}</a>
                        @if ($year->enrollments_count === 0)
                            <span class="mx-1.5 text-slate-300">|</span>
                            <x-admin.delete-button :action="route('admin.academic-years.destroy', $year)" :what="__('academic year :name', ['name' => $year->name])" />
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-admin.table>

        @if ($years->count() > 1)
            <form method="POST" x-data="{ to: @js((string) $years->first()->id) }" :action="@js(url('admin/academic-years')) + '/' + to + '/copy'" class="panel mt-6 grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                @csrf
                <div class="sm:col-span-2 lg:col-span-4">
                    <h2 class="font-semibold text-ink">{{ __('Start a new year faster') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('Copy fee amounts and the weekly timetable from one year into another. Entries the target year already has are kept.') }}</p>
                </div>
                <div><label for="copy-from" class="form-label">{{ __('Copy from') }}</label>
                    <select id="copy-from" name="from" class="form-input">@foreach ($years->skip(1) as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach @foreach ($years->take(1) as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach</select></div>
                <div><label for="copy-to" class="form-label">{{ __('Into') }}</label>
                    <select id="copy-to" class="form-input" x-model="to">@foreach ($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach</select></div>
                <div class="space-y-1 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" name="fees" value="1" checked class="rounded border-line"> {{ __('Fee amounts') }}</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="timetable" value="1" checked class="rounded border-line"> {{ __('Timetable') }}</label>
                </div>
                <div><button class="btn btn-primary w-full">{{ __('Copy') }}</button></div>
            </form>
        @endif
    @endif
@endsection
