@extends('layouts.admin')

@section('title', __($config['title']))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __($config['title'])]]" />@endsection

@php
    $isAdmission = $type === 'admission';
    $filters = ['' => __('Still open'), ...collect(\App\Enums\InquiryStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(), 'all' => __('All')];
    $current = (string) request('status');
@endphp

@section('content')
    <x-admin.page-header :title="__($config['title'])" :description="$isAdmission ? __('Sent from the admission inquiry form on the website.') : __('Sent from the Contact Us page.')">
        @can('export', $config['model'])
            <a href="{{ route($config['route'].'.export') }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Download CSV') }}</a>
        @endcan
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search name, phone, reference')">
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-select" data-auto-submit>
            @foreach ($filters as $value => $label)
                @php $count = match ($value) { '' => $counts->except('closed')->sum(), 'all' => $counts->sum(), default => $counts[$value] ?? 0 }; @endphp
                <option value="{{ $value }}" @selected($current === (string) $value)>{{ $label }} ({{ $count }})</option>
            @endforeach
        </select>
    </x-admin.filters>

    @if ($inquiries->isEmpty())
        <x-admin.empty :title="$search ? __('Nothing matches “:search”', ['search' => $search]) : __('Nothing here')" icon="inbox">
            {{ $current === '' && ! $search ? ($isAdmission ? __('New admission inquiries from the website will appear here.') : __('New messages from the website will appear here.')) : '' }}
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Reference') }}</th>
                    <th class="px-4 py-3 font-medium">{{ $isAdmission ? __('Parent and student') : __('From') }}</th>
                    <th class="px-4 py-3 font-medium">{{ $isAdmission ? __('Grade') : __('Subject') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Phone') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Received') }}</th>
                </tr>
            </x-slot:head>
            @foreach ($inquiries as $inquiry)
                <tr @class(['font-medium' => $inquiry->status === \App\Enums\InquiryStatus::New])>
                    <td class="px-4 py-3 whitespace-nowrap"><a href="{{ route($config['route'].'.show', $inquiry) }}" class="font-mono text-link hover:underline">{{ $inquiry->reference }}</a></td>
                    <td class="px-4 py-3">
                        @if ($isAdmission)
                            <span class="block text-ink">{{ $inquiry->guardian_name }}</span><span class="block text-xs font-normal text-muted">{{ __('for :name', ['name' => $inquiry->student_name]) }}</span>
                        @else
                            {{ $inquiry->name }}
                        @endif
                    </td>
                    <td class="px-4 py-3 sm:max-w-56 sm:truncate">{{ $isAdmission ? $inquiry->applying_grade : $inquiry->subject }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">@if ($inquiry->phone)<a href="tel:{{ $inquiry->phone }}" class="hover:text-brand">{{ $inquiry->phone }}</a>@else — @endif</td>
                    <td class="px-4 py-3"><span class="badge {{ $inquiry->status->badgeClasses() }}">{{ $inquiry->status->label() }}</span></td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted" title="{{ \App\Support\NepaliDate::format($inquiry->created_at, 'both', true) }}">{{ $inquiry->created_at->diffForHumans() }}</td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $inquiries->links() }}</div>
    @endif
@endsection
