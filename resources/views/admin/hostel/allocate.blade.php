@extends('layouts.admin')

@section('title', __('Allocate Hostel Bed'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Hostel'), 'url' => route('admin.hostel.index')],
        ['label' => __('Bed Allocations'), 'url' => route('admin.hostel.allocations')],
        ['label' => __('Allocate Bed')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Allocate Hostel Bed')" :description="__('Assign a student to a residential hostel room and bed slot.')">
        <a href="{{ route('admin.hostel.allocations') }}" class="btn btn-secondary">{{ __('Back to Allocations') }}</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">{{ __('Please fix the following errors:') }}</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-2xl" x-data="{
        buildings: {{ Js::from($buildings) }},
        selectedBuildingId: '',
        get rooms() {
            let b = this.buildings.find(x => x.id == this.selectedBuildingId);
            return b ? b.rooms : [];
        }
    }">
        <form method="POST" action="{{ route('admin.hostel.allocations.store') }}" class="card p-6 space-y-4">
            @csrf

            <x-admin.student-picker name="student_id" for="hostel" :label="__('Boarding student')" required />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="building_id" class="form-label required">{{ __('Select Hostel Building') }}</label>
                    <select id="building_id" x-model="selectedBuildingId" class="form-select w-full" required>
                        <option value="">{{ __('-- Choose Building --') }}</option>
                        <template x-for="b in buildings" :key="b.id">
                            <option :value="b.id" x-text="b.name + ' (' + b.type + ')'"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label for="hostel_room_id" class="form-label required">{{ __('Select Room') }}</label>
                    <select name="hostel_room_id" id="hostel_room_id" class="form-select w-full" required :disabled="!selectedBuildingId">
                        <option value="">{{ __('-- Choose Room --') }}</option>
                        <template x-for="r in rooms" :key="r.id">
                            <option :value="r.id" x-text="@js(__('Room :room (:beds beds, :fee/mo)')).replace(':room', r.room_no).replace(':beds', r.total_beds).replace(':fee', r.fee)"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="bed_no" class="form-label required">{{ __('Bed Number / Label') }}</label>
                    <input type="text" name="bed_no" id="bed_no" value="{{ old('bed_no') }}" placeholder="{{ __('e.g. Bed-A or 1') }}" class="form-input w-full font-mono font-semibold" required>
                </div>
                <x-admin.date-field name="allocated_at" id="allocated_at" :label="__('Allocation date')" :value="today()" required />
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.hostel.allocations') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Confirm Allocation') }}</button>
            </div>
        </form>
    </div>
@endsection
