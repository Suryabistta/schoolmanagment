@extends('layouts.admin')

@section('title', 'Activity log')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Activity log']]" />@endsection

@php
    // "news_article.updated" → "News article updated"
    $describe = fn (string $action) => \Illuminate\Support\Str::ucfirst(str_replace(['_', '.'], ' ', $action));
@endphp

@section('content')
    <x-admin.page-header title="Activity log" description="Who changed what, and when. Kept for accountability; it cannot be edited." />

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <label for="f-user" class="sr-only">User</label>
        <select id="f-user" name="user" class="form-input w-auto">
            <option value="">Everyone</option>
            @foreach ($users as $id => $name)<option value="{{ $id }}" @selected((string) request('user') === (string) $id)>{{ $name }}</option>@endforeach
        </select>
        <label for="f-area" class="sr-only">Area</label>
        <select id="f-area" name="area" class="form-input w-auto">
            <option value="">All areas</option>
            @foreach ($areas as $area)<option value="{{ $area }}" @selected(request('area') === $area)>{{ $describe($area) }}</option>@endforeach
        </select>
        <button class="btn btn-secondary">Filter</button>
    </form>

    @if ($logs->isEmpty())
        <x-admin.empty title="No activity recorded yet" icon="clipboard-document-list" />
    @else
        <x-admin.table>
            <x-slot:head><tr><th class="px-4 py-3 font-medium">When</th><th class="px-4 py-3 font-medium">Who</th><th class="px-4 py-3 font-medium">What</th><th class="px-4 py-3 font-medium">Details</th></tr></x-slot:head>
            @foreach ($logs as $log)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap text-muted" title="{{ $log->created_at }}">{{ $log->created_at->diffForHumans() }}</td>
                    <td class="px-4 py-3">
                        {{ $log->user?->name ?? 'System' }}
                        @if ($log->support_user_id)<span class="block text-xs text-red-700">via platform support ({{ $log->supportUser?->name ?? 'removed user' }})</span>@endif
                    </td>
                    <td class="px-4 py-3">{{ $describe($log->action) }} @if ($log->auditable_id)<span class="text-xs text-muted">#{{ $log->auditable_id }}</span>@endif</td>
                    <td class="max-w-xs truncate px-4 py-3 text-xs text-muted">
                        @if (is_array($log->changes))
                            {{ array_is_list($log->changes) ? implode(', ', $log->changes) : collect($log->changes)->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? $v : json_encode($v)))->join(', ') }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $logs->links() }}</div>
    @endif
@endsection
