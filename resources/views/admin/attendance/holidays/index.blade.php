@extends('layouts.admin')

@section('title', __('Holidays'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Attendance'), 'url' => route('admin.attendance.index')], ['label' => __('Holidays')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Holidays :year BS', ['year' => $bsYear])" :description="__('School holidays (Dashain, Tihar, local festivals …). Saturdays are always off and need no entry.')">
        <a href="{{ route('admin.attendance.holidays.index', ['year' => $bsYear - 1]) }}" class="btn btn-secondary">{{ $bsYear - 1 }}</a>
        <a href="{{ route('admin.attendance.holidays.index', ['year' => $bsYear + 1]) }}" class="btn btn-secondary">{{ $bsYear + 1 }}</a>
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.attendance.holidays.store') }}" class="panel mb-6 grid grid-cols-1 max-w-3xl gap-4 p-5 sm:grid-cols-2" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        <x-admin.date-field name="date" :label="__('Date')" required />
        <x-admin.field name="title" :label="__('Holiday')" required maxlength="150" :placeholder="__('e.g. Dashain (Vijaya Dashami)')" />
        <div class="sm:col-span-2"><button type="submit" class="btn btn-primary" :disabled="saving">{{ __('Add holiday') }}</button></div>
    </form>

    @if ($holidays->isEmpty())
        <x-admin.empty :title="__('No holidays in :year BS yet', ['year' => $bsYear])" icon="calendar" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Date') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Holiday') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($holidays as $holiday)
                <tr>
                    <td class="px-4 py-3 text-muted">{{ \App\Support\NepaliDate::format($holiday->date) }} · {{ $holiday->date->translatedFormat('D') }}</td>
                    <td class="px-4 py-3 text-ink">{{ $holiday->title }}</td>
                    <td class="px-4 py-3 text-right"><x-admin.delete-button :action="route('admin.attendance.holidays.destroy', $holiday)" what="{{ $holiday->title }}" /></td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
