@php($building ??= null)
@extends('layouts.admin')

@section('title', $building ? 'Edit hostel' : 'Add Hostel Building')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Hostel', 'url' => route('admin.hostel.index')],
        ['label' => 'Add Building']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Add Hostel Building" description="Register a new residential boarding house or dormitory block.">
        <a href="{{ route('admin.hostel.index') }}" class="btn btn-secondary">Back to Hostels</a>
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

    <div class="max-w-2xl">
        <form method="POST" action="{{ $building ? route('admin.hostel.buildings.update', $building) : route('admin.hostel.buildings.store') }}" class="card p-6 space-y-4">
            @csrf
            @if ($building) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="form-label required">Hostel / Building Name</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $building?->name) }}" placeholder="e.g. Sagarmatha Boys Hostel" class="form-input w-full font-semibold" required>
                </div>
                <div>
                    <label for="type" class="form-label required">Hostel Category</label>
                    <select name="type" id="type" class="form-select w-full" required>
                        <option value="boys" {{ old('type', $building?->type) === 'boys' ? 'selected' : '' }}>Boys Hostel</option>
                        <option value="girls" {{ old('type', $building?->type) === 'girls' ? 'selected' : '' }}>Girls Hostel</option>
                        <option value="co-ed" {{ old('type', $building?->type) === 'co-ed' ? 'selected' : '' }}>Co-Ed</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="warden_name" class="form-label required">Hostel Warden Name</label>
                    <input type="text" name="warden_name" id="warden_name" value="{{ old('warden_name', $building?->warden_name) }}" placeholder="e.g. Rajan Gurung" class="form-input w-full" required>
                </div>
                <div>
                    <label for="warden_phone" class="form-label required">Warden Phone Number</label>
                    <input type="tel" name="warden_phone" id="warden_phone" value="{{ old('warden_phone', $building?->warden_phone) }}" placeholder="e.g. 98XXXXXXXX" class="form-input w-full font-mono" required>
                </div>
            </div>

            <div>
                <label for="address" class="form-label">Location / Address</label>
                <input type="text" name="address" id="address" value="{{ old('address', $building?->address) }}" placeholder="e.g. North Campus, Block B" class="form-input w-full">
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.hostel.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Building</button>
            </div>
        </form>
    </div>
@endsection
