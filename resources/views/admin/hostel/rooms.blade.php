@extends('layouts.admin')

@section('title', __('Rooms in :building', ['building' => $building->name]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Hostel'), 'url' => route('admin.hostel.index')],
        ['label' => $building->name]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__(':building - Rooms & Beds', ['building' => $building->name])" :description="__('Warden: :name (:phone)', ['name' => $building->warden_name, 'phone' => $building->warden_phone])">
        <a href="{{ route('admin.hostel.index') }}" class="btn btn-secondary">{{ __('Back to Hostels') }}</a>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="card p-6 h-fit">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Add Room to Building') }}</h3>

            <form method="POST" action="{{ route('admin.hostel.rooms.store', $building) }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="room_no" class="form-label required">{{ __('Room Number') }}</label>
                        <input type="text" name="room_no" id="room_no" placeholder="101" class="form-input w-full font-mono font-bold" required>
                    </div>
                    <div>
                        <label for="total_beds" class="form-label required">{{ __('Total Beds') }}</label>
                        <input type="number" name="total_beds" id="total_beds" value="4" min="1" max="20" class="form-input w-full font-mono" required>
                    </div>
                </div>

                <div>
                    <label for="room_type" class="form-label required">{{ __('Room Arrangement') }}</label>
                    <select name="room_type" id="room_type" class="form-select w-full" required>
                        <option value="single">{{ __('Single Bed') }}</option>
                        <option value="double">{{ __('Double Sharing (2 Beds)') }}</option>
                        <option value="triple">{{ __('Triple Sharing (3 Beds)') }}</option>
                        <option value="dormitory" selected>{{ __('Dormitory (4+ Beds)') }}</option>
                    </select>
                </div>

                <div>
                    <label for="monthly_fee" class="form-label required">{{ __('Monthly Boarding Fee (NPR)') }}</label>
                    <input type="number" step="0.01" name="monthly_fee" id="monthly_fee" value="8000.00" class="form-input w-full font-mono font-bold" required>
                </div>

                <button type="submit" class="btn btn-primary w-full mt-2">
                    {{ __('Add Room') }}
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 card p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Room List') }}</h3>

            @if ($building->rooms->isEmpty())
                <p class="text-xs text-muted">{{ __('No rooms added to this building yet.') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                                <th class="py-2.5 px-3">{{ __('Room No') }}</th>
                                <th class="py-2.5 px-3">{{ __('Type') }}</th>
                                <th class="py-2.5 px-3 text-center">{{ __('Beds (Occ / Tot)') }}</th>
                                <th class="py-2.5 px-3 text-right">{{ __('Fee (NPR)') }}</th>
                                <th class="py-2.5 px-3">{{ __('Occupants') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($building->rooms as $rm)
                                @php
                                    $activeAllocs = $rm->allocations->where('status', 'allocated');
                                @endphp
                                <tr>
                                    <td class="py-2.5 px-3 font-mono font-bold text-slate-800">{{ $rm->room_no }}</td>
                                    <td class="py-2.5 px-3 text-xs capitalize text-slate-600">{{ __(ucfirst($rm->room_type)) }}</td>
                                    <td class="py-2.5 px-3 text-center text-xs font-mono">
                                        <span class="{{ $activeAllocs->count() >= $rm->total_beds ? 'text-rose-700 font-bold' : 'text-emerald-700 font-semibold' }}">
                                            {{ $activeAllocs->count() }}
                                        </span>
                                        <span class="text-muted">/ {{ $rm->total_beds }}</span>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-xs font-semibold">
                                        {{ \App\Services\Fees\Money::rupees($rm->monthly_fee) }}
                                    </td>
                                    <td class="py-2.5 px-3 text-2xs text-muted">
                                        @forelse ($activeAllocs as $alloc)
                                            <div>&bull; {{ __('Bed :bed: :name', ['bed' => $alloc->bed_no, 'name' => $alloc->student?->fullName()]) }}</div>
                                        @empty
                                            <span class="text-emerald-600 font-medium">{{ __('All beds vacant') }}</span>
                                            <div><form method="POST" action="{{ route('admin.hostel.rooms.destroy', [$building, $rm]) }}" class="inline" onsubmit="return confirm(@js(__('Remove this room?')))">@csrf @method('DELETE')<button class="text-xs font-medium text-red-700 hover:underline">{{ __('Remove room') }}</button></form></div>
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
