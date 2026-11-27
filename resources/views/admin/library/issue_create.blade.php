@extends('layouts.admin')

@section('title', __('Issue a Book'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Library'), 'url' => route('admin.library.index')],
        ['label' => __('Circulation'), 'url' => route('admin.library.issues')],
        ['label' => __('Issue Book')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Issue a Book')" :description="__('Assign a library book loan to a student or staff member.')">
        <a href="{{ route('admin.library.issues') }}" class="btn btn-secondary">{{ __('Back to Circulation') }}</a>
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

    <div class="max-w-2xl" x-data="{ borrowerType: @js(old('borrower_type', 'student')) }">
        <form method="POST" action="{{ route('admin.library.issues.store') }}" class="card p-6 space-y-4">
            @csrf

            <div>
                <label for="book_id" class="form-label required">{{ __('Select Book') }}</label>
                <select name="book_id" id="book_id" class="form-select w-full" required>
                    <option value="">{{ __('-- Choose Book --') }}</option>
                    @foreach ($books as $b)
                        <option value="{{ $b->id }}" {{ old('book_id') == $b->id ? 'selected' : '' }}>
                            {{ $b->title }} ({{ __('Acc: :number | Avail: :count', ['number' => $b->accession_no, 'count' => $b->available_copies]) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label required">{{ __('Borrower Type') }}</label>
                <div class="flex items-center gap-6 mt-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="borrower_type" value="student" x-model="borrowerType" class="text-primary">
                        <span class="text-sm">{{ __('Student') }}</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="borrower_type" value="staff" x-model="borrowerType" class="text-primary">
                        <span class="text-sm">{{ __('Staff / Faculty') }}</span>
                    </label>
                </div>
            </div>

            <div x-show="borrowerType === 'student'" x-transition:enter.opacity.duration.150ms>
                <x-admin.student-picker name="student_id" for="library" :label="__('Student')" />
            </div>

            <div x-show="borrowerType === 'staff'" x-cloak x-transition:enter.opacity.duration.150ms>
                <label for="staff_id" class="form-label required">{{ __('Select Staff Member') }}</label>
                <select name="staff_id" id="staff_id" class="form-select w-full">
                    <option value="">{{ __('-- Choose Staff Member --') }}</option>
                    @foreach ($staffMembers as $sm)
                        <option value="{{ $sm->id }}" {{ old('staff_id') == $sm->id ? 'selected' : '' }}>
                            {{ $sm->name }} ({{ $sm->designation }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-admin.date-field name="issued_at" id="issued_at" :label="__('Issue date')" :value="today()" required />
                <x-admin.date-field name="due_at" id="due_at" :label="__('Return by')" :value="today()->addDays(14)" required />
            </div>

            <div>
                <label for="notes" class="form-label">{{ __('Notes (Optional)') }}</label>
                <textarea name="notes" id="notes" rows="2" class="form-input w-full" placeholder="{{ __('Condition of book, special permissions...') }}">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.library.issues') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Confirm Issue') }}</button>
            </div>
        </form>
    </div>
@endsection
