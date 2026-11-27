@extends('layouts.admin')

@section('title', __('Allocate bed'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Hostel'), 'url' => route('admin.hostel.index')],
        ['label' => __('Bed allocations'), 'url' => route('admin.hostel.allocations')],
        ['label' => __('Allocate bed')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Allocate bed')" />

    <form method="POST" action="{{ route('admin.hostel.allocations.store') }}" class="max-w-3xl" x-data="{
        saving: false,
        buildings: {{ Js::from($buildings) }},
        selectedBuildingId: '',
        get rooms() {
            let b = this.buildings.find(x => x.id == this.selectedBuildingId);
            return b ? b.rooms : [];
        }
    }" @submit="saving = true">
        @csrf

        <div class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <div class="sm:col-span-2">
                <x-admin.student-picker name="student_id" for="hostel" :label="__('Boarding student')" required />
            </div>
            <div>
                <label for="building_id" class="form-label required">{{ __('Hostel') }}</label>
                <select id="building_id" x-model="selectedBuildingId" class="form-select w-full" required>
                    <option value="">{{ __('Choose a hostel') }}</option>
                    <template x-for="b in buildings" :key="b.id">
                        <option :value="b.id" x-text="b.name + ' (' + b.type + ')'"></option>
                    </template>
                </select>
            </div>
            <div>
                <label for="hostel_room_id" class="form-label required">{{ __('Room') }}</label>
                <select name="hostel_room_id" id="hostel_room_id" class="form-select w-full" required :disabled="!selectedBuildingId" @error('hostel_room_id') aria-invalid="true" @enderror>
                    <option value="">{{ __('Choose a room') }}</option>
                    <template x-for="r in rooms" :key="r.id">
                        <option :value="r.id" x-text="@js(__('Room :room (:beds beds, :fee/mo)')).replace(':room', r.room_no).replace(':beds', r.total_beds).replace(':fee', r.fee)"></option>
                    </template>
                </select>
                @error('hostel_room_id')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <x-admin.field name="bed_no" id="bed_no" :label="__('Bed')" required maxlength="20" :placeholder="__('e.g. Bed-A or 1')" />
            <x-admin.date-field name="allocated_at" id="allocated_at" :label="__('Allocation date')" :value="today()" required />
        </div>

        <x-admin.form-actions :cancel="route('admin.hostel.allocations')" :submit="__('Allocate bed')" />
    </form>
@endsection
