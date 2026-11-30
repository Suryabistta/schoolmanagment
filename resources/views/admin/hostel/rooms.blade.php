@extends('layouts.admin')

@section('title', __('Rooms in :building', ['building' => $building->name]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Hostel'), 'url' => route('admin.hostel.index')],
        ['label' => $building->name]
    ]" />
@endsection

@section('content')
    @php($roomTypes = ['single' => __('Single Bed'), 'double' => __('Double Sharing (2 Beds)'), 'triple' => __('Triple Sharing (3 Beds)'), 'dormitory' => __('Dormitory (4+ Beds)')])
    <x-admin.page-header :title="$building->name" :description="__('Warden: :name (:phone)', ['name' => $building->warden_name, 'phone' => $building->warden_phone])">
        <a href="{{ route('admin.hostel.buildings.edit', $building) }}" class="btn btn-secondary">{{ __('Edit building') }}</a>
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.hostel.rooms.store', $building) }}" class="card mb-6 flex flex-wrap items-end gap-3 p-5">
        @csrf
        <div class="w-[calc(50%-0.375rem)] sm:w-32">
            <label for="room_no" class="form-label required">{{ __('Room no.') }}</label>
            <input type="text" name="room_no" id="room_no" value="{{ old('room_no') }}" maxlength="20" placeholder="101" class="form-input tabular-nums" required @error('room_no') aria-invalid="true" @enderror>
        </div>
        <div class="w-[calc(50%-0.375rem)] sm:w-28">
            <label for="total_beds" class="form-label required">{{ __('Beds') }}</label>
            <input type="number" name="total_beds" id="total_beds" value="{{ old('total_beds', 4) }}" min="1" max="20" class="form-input tabular-nums" required @error('total_beds') aria-invalid="true" @enderror>
        </div>
        <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
            <label for="room_type" class="form-label required">{{ __('Arrangement') }}</label>
            <select name="room_type" id="room_type" class="form-select w-full" required>
                @foreach ($roomTypes as $value => $label)
                    <option value="{{ $value }}" @selected(old('room_type', 'dormitory') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full sm:w-44">
            <label for="monthly_fee" class="form-label required">{{ __('Monthly fee (NPR)') }}</label>
            <input type="number" step="0.01" min="0" name="monthly_fee" id="monthly_fee" value="{{ old('monthly_fee', '8000.00') }}" class="form-input tabular-nums" required @error('monthly_fee') aria-invalid="true" @enderror>
        </div>
        <button type="submit" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add room') }}</button>
    </form>

    @if ($building->rooms->isEmpty())
        <x-admin.empty :title="__('No rooms yet')" icon="home-modern">{{ __('Add the first room with the form above.') }}</x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Room') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Arrangement') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Beds taken') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Monthly fee') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Occupants') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($building->rooms as $rm)
                @php($activeAllocs = $rm->allocations->where('status', 'allocated'))
                <tr>
                    <td class="px-4 py-3 font-medium text-ink tabular-nums">{{ $rm->room_no }}</td>
                    <td class="px-4 py-3 text-muted">{{ __(ucfirst($rm->room_type)) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                        <span @class(['font-medium', 'text-red-700' => $activeAllocs->count() >= $rm->total_beds, 'text-ink' => $activeAllocs->count() < $rm->total_beds])>{{ $activeAllocs->count() }}</span>
                        <span class="text-muted">/ {{ $rm->total_beds }}</span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ \App\Services\Fees\Money::rupees($rm->monthly_fee) }}</td>
                    <td class="px-4 py-3">
                        @forelse ($activeAllocs as $alloc)
                            <span class="block">{{ __('Bed :bed: :name', ['bed' => $alloc->bed_no, 'name' => $alloc->student?->fullName()]) }}</span>
                        @empty
                            <span class="text-muted">{{ __('All beds vacant') }}</span>
                        @endforelse
                    </td>
                    <td class="px-4 py-3">@if ($activeAllocs->isEmpty())<div class="flex justify-end gap-3">
                            <x-admin.delete-button :action="route('admin.hostel.rooms.destroy', [$building, $rm])" :label="__('Remove')" what="{{ __('Room :room', ['room' => $rm->room_no]) }}" :confirm="__('Remove this room?')" />
                        </div>@endif</td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
