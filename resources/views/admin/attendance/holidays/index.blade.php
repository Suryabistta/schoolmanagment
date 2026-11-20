@extends('layouts.admin')

@section('title', 'Holidays')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Attendance', 'url' => route('admin.attendance.index')], ['label' => 'Holidays']]" />@endsection

@section('content')
    <x-admin.page-header title="Holidays {{ $bsYear }} BS" description="School holidays (Dashain, Tihar, local festivals …). Saturdays are always off and need no entry.">
        <a href="{{ route('admin.attendance.holidays.index', ['year' => $bsYear - 1]) }}" class="btn btn-secondary">{{ $bsYear - 1 }}</a>
        <a href="{{ route('admin.attendance.holidays.index', ['year' => $bsYear + 1]) }}" class="btn btn-secondary">{{ $bsYear + 1 }}</a>
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.attendance.holidays.store') }}" class="panel mb-6 grid max-w-3xl gap-4 p-5 sm:grid-cols-2" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        <x-admin.date-field name="date" label="Date" required />
        <x-admin.field name="title" label="Holiday" required maxlength="150" placeholder="e.g. Dashain (Vijaya Dashami)" />
        <div class="sm:col-span-2"><button type="submit" class="btn btn-primary" :disabled="saving">Add holiday</button></div>
    </form>

    @if ($holidays->isEmpty())
        <x-admin.empty title="No holidays in {{ $bsYear }} BS yet" icon="calendar" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Holiday</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @foreach ($holidays as $holiday)
                <tr>
                    <td class="px-4 py-3 text-muted">{{ \App\Support\NepaliDate::format($holiday->date) }} · {{ $holiday->date->format('D') }}</td>
                    <td class="px-4 py-3 text-ink">{{ $holiday->title }}</td>
                    <td class="px-4 py-3 text-right"><x-admin.delete-button :action="route('admin.attendance.holidays.destroy', $holiday)" what="{{ $holiday->title }}" /></td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
