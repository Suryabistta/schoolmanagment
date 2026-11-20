@extends('layouts.admin')

@section('title', 'Allocate Hostel Bed')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Hostel', 'url' => route('admin.hostel.index')],
        ['label' => 'Bed Allocations', 'url' => route('admin.hostel.allocations')],
        ['label' => 'Allocate Bed']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Allocate Hostel Bed" description="Assign a student to a residential hostel room and bed slot.">
        <a href="{{ route('admin.hostel.allocations') }}" class="btn btn-secondary">Back to Allocations</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">Please fix the following errors:</h3>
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

            <div>
                <label for="student_id" class="form-label required">Select Boarding Student</label>
                <select name="student_id" id="student_id" class="form-select w-full" required>
                    <option value="">-- Choose Student --</option>
                    @foreach ($students as $st)
                        <option value="{{ $st->id }}">{{ $st->fullName() }} ({{ $st->admission_no }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label required">Select Hostel Building</label>
                    <select x-model="selectedBuildingId" class="form-select w-full" required>
                        <option value="">-- Choose Building --</option>
                        <template x-for="b in buildings" :key="b.id">
                            <option :value="b.id" x-text="b.name + ' (' + b.type + ')'"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label for="hostel_room_id" class="form-label required">Select Room</label>
                    <select name="hostel_room_id" id="hostel_room_id" class="form-select w-full" required :disabled="!selectedBuildingId">
                        <option value="">-- Choose Room --</option>
                        <template x-for="r in rooms" :key="r.id">
                            <option :value="r.id" x-text="'Room ' + r.room_no + ' (' + r.total_beds + ' beds, Rs. ' + r.monthly_fee + '/mo)'"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="bed_no" class="form-label required">Bed Number / Label</label>
                    <input type="text" name="bed_no" id="bed_no" placeholder="e.g. Bed-A or 1" class="form-input w-full font-mono font-semibold" required>
                </div>
                <div>
                    <label for="allocated_at" class="form-label required">Allocation Date (AD)</label>
                    <input type="date" name="allocated_at" id="allocated_at" value="{{ old('allocated_at', today()->toDateString()) }}" class="form-input w-full" required>
                </div>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.hostel.allocations') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Confirm Allocation</button>
            </div>
        </form>
    </div>
@endsection
