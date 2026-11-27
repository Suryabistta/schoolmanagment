@extends('layouts.admin')

@section('title', __('Hostel & Boarding Management'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Hostel')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Hostel & Boarding Management')" :description="__('Manage boarding buildings, room configurations, and student bed allocations.')">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.hostel.allocations') }}" class="btn btn-secondary">
                <x-heroicon-o-user-group class="size-4 mr-1.5" />
                <span>{{ __('Bed Allocations') }}</span>
            </a>
            <a href="{{ route('admin.hostel.buildings.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4 mr-1.5" />
                <span>{{ __('Add Hostel Building') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Hostel Buildings') }}</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_buildings']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Total Rooms') }}</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_rooms']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Total Bed Capacity') }}</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_beds']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Boarders (Occupied)') }}</p>
            <p class="text-2xl font-bold text-sky-600 mt-1">{{ number_format($stats['occupied_beds']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Vacant Beds') }}</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['vacant_beds']) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($buildings as $b)
            <div class="card p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold uppercase {{ $b->type === 'boys' ? 'bg-blue-50 text-blue-700' : ($b->type === 'girls' ? 'bg-pink-50 text-pink-700' : 'bg-purple-50 text-purple-700') }}">
                            {{ ['boys' => __('Boys Hostel'), 'girls' => __('Girls Hostel'), 'co-ed' => __('Co-Ed Hostel')][$b->type] ?? __(':type Hostel', ['type' => $b->type]) }}
                        </span>
                        <span class="text-xs text-muted font-mono">{{ trans_choice(':count Room|:count Rooms', $b->rooms_count, ['count' => $b->rooms_count]) }}</span>
                    </div>

                    <h3 class="text-lg font-bold text-slate-800 mb-1">{{ $b->name }}</h3>
                    <p class="text-xs text-slate-600 mb-4">{{ $b->address ?? __('On Campus') }}</p>

                    <div class="border-t border-border pt-3 text-xs space-y-1.5 text-slate-700">
                        <div class="flex justify-between">
                            <span class="text-muted">{{ __('Warden:') }}</span>
                            <span class="font-medium">{{ $b->warden_name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">{{ __('Contact:') }}</span>
                            <span class="font-mono">{{ $b->warden_phone }}</span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-border">
                    <a href="{{ route('admin.hostel.rooms', $b) }}" class="btn btn-secondary w-full text-xs">
                        {{ __('Manage Rooms & Beds →') }}
                    </a>
                    <div class="mt-3 flex justify-center gap-4">
                        <a href="{{ route('admin.hostel.buildings.edit', $b) }}" class="text-xs font-medium text-link hover:underline">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('admin.hostel.buildings.destroy', $b) }}" class="inline" onsubmit="return confirm(@js(__('Delete this hostel and its rooms?')))">@csrf @method('DELETE')<button class="text-xs font-medium text-red-700 hover:underline">{{ __('Delete') }}</button></form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full card p-12 text-center text-muted">
                <x-heroicon-o-home-modern class="size-12 mx-auto text-slate-300 mb-3" />
                <p class="font-medium text-slate-700">{{ __('No hostel buildings configured yet.') }}</p>
                <a href="{{ route('admin.hostel.buildings.create') }}" class="btn btn-primary mt-4">{{ __('Add First Hostel') }}</a>
            </div>
        @endforelse
    </div>
@endsection
