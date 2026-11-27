@extends('layouts.admin')

@section('title', 'Rooms in ' . $building->name)
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Hostel', 'url' => route('admin.hostel.index')],
        ['label' => $building->name]
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="{{ $building->name }} - Rooms &amp; Beds" description="Warden: {{ $building->warden_name }} ({{ $building->warden_phone }})">
        <a href="{{ route('admin.hostel.index') }}" class="btn btn-secondary">Back to Hostels</a>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="card p-6 h-fit">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Add Room to Building</h3>

            <form method="POST" action="{{ route('admin.hostel.rooms.store', $building) }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="room_no" class="form-label required">Room Number</label>
                        <input type="text" name="room_no" id="room_no" placeholder="101" class="form-input w-full font-mono font-bold" required>
                    </div>
                    <div>
                        <label for="total_beds" class="form-label required">Total Beds</label>
                        <input type="number" name="total_beds" id="total_beds" value="4" min="1" max="20" class="form-input w-full font-mono" required>
                    </div>
                </div>

                <div>
                    <label for="room_type" class="form-label required">Room Arrangement</label>
                    <select name="room_type" id="room_type" class="form-select w-full" required>
                        <option value="single">Single Bed</option>
                        <option value="double">Double Sharing (2 Beds)</option>
                        <option value="triple">Triple Sharing (3 Beds)</option>
                        <option value="dormitory" selected>Dormitory (4+ Beds)</option>
                    </select>
                </div>

                <div>
                    <label for="monthly_fee" class="form-label required">Monthly Boarding Fee (NPR)</label>
                    <input type="number" step="0.01" name="monthly_fee" id="monthly_fee" value="8000.00" class="form-input w-full font-mono font-bold" required>
                </div>

                <button type="submit" class="btn btn-primary w-full mt-2">
                    Add Room
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 card p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Room List</h3>

            @if ($building->rooms->isEmpty())
                <p class="text-xs text-muted">No rooms added to this building yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                                <th class="py-2.5 px-3">Room No</th>
                                <th class="py-2.5 px-3">Type</th>
                                <th class="py-2.5 px-3 text-center">Beds (Occ / Tot)</th>
                                <th class="py-2.5 px-3 text-right">Fee (NPR)</th>
                                <th class="py-2.5 px-3">Occupants</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($building->rooms as $rm)
                                @php
                                    $activeAllocs = $rm->allocations->where('status', 'allocated');
                                @endphp
                                <tr>
                                    <td class="py-2.5 px-3 font-mono font-bold text-slate-800">{{ $rm->room_no }}</td>
                                    <td class="py-2.5 px-3 text-xs capitalize text-slate-600">{{ $rm->room_type }}</td>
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
                                            <div>&bull; Bed {{ $alloc->bed_no }}: {{ $alloc->student?->fullName() }}</div>
                                        @empty
                                            <span class="text-emerald-600 font-medium">All beds vacant</span>
                                            <div><form method="POST" action="{{ route('admin.hostel.rooms.destroy', [$building, $rm]) }}" class="inline" onsubmit="return confirm('Remove this room?')">@csrf @method('DELETE')<button class="text-xs font-medium text-red-700 hover:underline">Remove room</button></form></div>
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
