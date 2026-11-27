@extends('layouts.admin')

@section('title', __($config['title']))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __($config['title'])]]" />@endsection

@php
    $isAdmission = $type === 'admission';
    $filters = ['' => __('Still open'), ...collect(\App\Enums\InquiryStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(), 'all' => __('All')];
    $current = request('status', '');
@endphp

@section('content')
    <x-admin.page-header :title="__($config['title'])" :description="$isAdmission ? __('Sent from the admission inquiry form on the website.') : __('Sent from the Contact Us page.')">
        @can('export', $config['model'])
            <a href="{{ route($config['route'].'.export') }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Download CSV') }}</a>
        @endcan
    </x-admin.page-header>

    <nav aria-label="{{ __('Status') }}" class="-mx-4 mb-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <ul class="flex gap-1 border-b border-line">
            @foreach ($filters as $value => $label)
                @php $count = match ($value) { '' => $counts->except('closed')->sum(), 'all' => $counts->sum(), default => $counts[$value] ?? 0 }; @endphp
                <li class="shrink-0">
                    <a href="{{ request()->fullUrlWithQuery(['status' => $value ?: null, 'page' => null]) }}" @if ($current === $value) aria-current="page" @endif
                       @class(['-mb-px inline-flex items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium', 'border-brand text-brand' => $current === $value, 'border-transparent text-muted hover:text-ink' => $current !== $value])>
                        {{ $label }} <span class="rounded-full bg-surface px-1.5 text-xs tabular-nums">{{ $count }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <x-admin.filters :search="$search" :placeholder="__('Search name, phone, reference')">
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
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
                <tr @class(['hover:bg-surface', 'font-medium' => $inquiry->status === \App\Enums\InquiryStatus::New])>
                    <td class="px-4 py-3 whitespace-nowrap"><a href="{{ route($config['route'].'.show', $inquiry) }}" class="font-mono text-link hover:underline">{{ $inquiry->reference }}</a></td>
                    <td class="px-4 py-3">
                        @if ($isAdmission)
                            <span class="block text-ink">{{ $inquiry->guardian_name }}</span><span class="block text-xs font-normal text-muted">{{ __('for :name', ['name' => $inquiry->student_name]) }}</span>
                        @else
                            {{ $inquiry->name }}
                        @endif
                    </td>
                    <td class="max-w-56 truncate px-4 py-3">{{ $isAdmission ? $inquiry->applying_grade : $inquiry->subject }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">@if ($inquiry->phone)<a href="tel:{{ $inquiry->phone }}" class="hover:text-brand">{{ $inquiry->phone }}</a>@else — @endif</td>
                    <td class="px-4 py-3"><span class="badge {{ $inquiry->status->badgeClasses() }}">{{ $inquiry->status->label() }}</span></td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted" title="{{ \App\Support\NepaliDate::format($inquiry->created_at, 'both', true) }}">{{ $inquiry->created_at->diffForHumans() }}</td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $inquiries->links() }}</div>
    @endif
@endsection
