@extends('layouts.admin')

@section('title', __('Activity log'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Activity log')]]" />@endsection

@php
    // "news_article.updated" → "News article updated"
    $describe = fn (string $action) => \Illuminate\Support\Str::ucfirst(str_replace(['_', '.'], ' ', $action));
@endphp

@section('content')
    <x-admin.page-header :title="__('Activity log')" :description="__('Who changed what, and when. Kept for accountability; it cannot be edited.')" />

    <form method="GET" class="toolbar">
        <label for="f-user" class="sr-only">{{ __('User') }}</label>
        <select id="f-user" name="user" class="form-select">
            <option value="">{{ __('Everyone') }}</option>
            @foreach ($users as $id => $name)<option value="{{ $id }}" @selected((string) request('user') === (string) $id)>{{ $name }}</option>@endforeach
        </select>
        <label for="f-area" class="sr-only">{{ __('Area') }}</label>
        <select id="f-area" name="area" class="form-select">
            <option value="">{{ __('All areas') }}</option>
            @foreach ($areas as $area)<option value="{{ $area }}" @selected(request('area') === $area)>{{ $describe($area) }}</option>@endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if (request()->hasAny(['user', 'area']))
            <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($logs->isEmpty())
        <x-admin.empty :title="__('No activity recorded yet')" icon="clipboard-document-list" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('When') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Who') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('What') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Details') }}</th>
                </tr>
            </x-slot:head>
            @foreach ($logs as $log)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap text-muted" title="{{ \App\Support\NepaliDate::format($log->created_at, withTime: true) }}">{{ $log->created_at->diffForHumans() }}</td>
                    <td class="px-4 py-3">
                        {{ $log->user?->name ?? __('System') }}
                        @if ($log->support_user_id)<span class="block text-xs text-red-700">{{ __('via platform support (:name)', ['name' => $log->supportUser?->name ?? __('removed user')]) }}</span>@endif
                    </td>
                    <td class="px-4 py-3">{{ $describe($log->action) }} @if ($log->auditable_id)<span class="text-xs text-muted">#{{ $log->auditable_id }}</span>@endif</td>
                    {{-- On one line, so the cell is truly empty (and hidden on phones) when there are no details. --}}
                    <td class="px-4 py-3 text-xs text-muted sm:max-w-xs sm:truncate">@if (is_array($log->changes)){{ array_is_list($log->changes) ? implode(', ', $log->changes) : collect($log->changes)->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? $v : json_encode($v)))->join(', ') }}@endif</td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $logs->links() }}</div>
    @endif
@endsection
