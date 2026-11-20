@extends('layouts.admin')

@section('title', 'Events')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Events']]" />@endsection

@section('content')
    <x-admin.page-header title="Events" description="Upcoming events show on the homepage and Events page; past events stay in the archive.">
        <a href="{{ route('admin.events.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add an event</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" placeholder="Search events">
        <label for="filter-show" class="sr-only">Show</label>
        <select id="filter-show" name="show" class="form-input w-auto">
            <option value="">All events</option>
            @foreach (['upcoming' => 'Upcoming', 'past' => 'Past', 'draft' => 'Drafts'] as $v => $l)
                <option value="{{ $v }}" @selected(request('show') === $v)>{{ $l }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    @if ($events->isEmpty())
        <x-admin.empty title="{{ request()->hasAny(['q', 'show']) ? 'No events match these filters' : 'No events yet' }}"
                       :action="route('admin.events.create')" action-label="Add an event" icon="calendar-days" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">Event</th>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Location</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @foreach ($events as $event)
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.events.edit', $event) }}" class="font-medium text-ink hover:text-brand">{{ $event->title }}</a>
                        @if ($event->is_cancelled)<span class="ml-1 rounded bg-red-50 px-1.5 py-0.5 text-xs text-red-800">Cancelled</span>@endif
                        @unless ($event->isUpcoming())<span class="ml-1 rounded bg-surface px-1.5 py-0.5 text-xs text-muted">Past</span>@endunless
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted">{{ \App\Support\NepaliDate::format($event->starts_at) }}</td>
                    <td class="px-4 py-3 text-muted">{{ $event->location ?: '—' }}</td>
                    <td class="px-4 py-3"><x-admin.status-badge :model="$event" /></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <form method="POST" action="{{ route('admin.events.status', $event) }}" class="inline">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $event->status->value === 'draft' ? 'published' : 'draft' }}">
                            <button class="text-sm font-medium text-link hover:underline">{{ $event->status->value === 'draft' ? 'Publish' : 'Unpublish' }}</button>
                        </form>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <a href="{{ route('admin.events.edit', $event) }}" class="text-sm font-medium text-link hover:underline">Edit</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <x-admin.delete-button :action="route('admin.events.destroy', $event)" what="“{{ $event->title }}”" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $events->links() }}</div>
    @endif
@endsection
