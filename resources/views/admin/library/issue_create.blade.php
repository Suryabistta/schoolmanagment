@extends('layouts.admin')

@section('title', 'Issue a Book')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Library', 'url' => route('admin.library.index')],
        ['label' => 'Circulation', 'url' => route('admin.library.issues')],
        ['label' => 'Issue Book']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Issue a Book" description="Assign a library book loan to a student or staff member.">
        <a href="{{ route('admin.library.issues') }}" class="btn btn-secondary">Back to Circulation</a>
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

    <div class="max-w-2xl" x-data="{ borrowerType: '{{ old('borrower_type', 'student') }}' }">
        <form method="POST" action="{{ route('admin.library.issues.store') }}" class="card p-6 space-y-4">
            @csrf

            <div>
                <label for="book_id" class="form-label required">Select Book</label>
                <select name="book_id" id="book_id" class="form-select w-full" required>
                    <option value="">-- Choose Book --</option>
                    @foreach ($books as $b)
                        <option value="{{ $b->id }}" {{ old('book_id') == $b->id ? 'selected' : '' }}>
                            {{ $b->title }} (Acc: {{ $b->accession_no }} | Avail: {{ $b->available_copies }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label required">Borrower Type</label>
                <div class="flex items-center gap-6 mt-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="borrower_type" value="student" x-model="borrowerType" class="text-primary">
                        <span class="text-sm">Student</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="borrower_type" value="staff" x-model="borrowerType" class="text-primary">
                        <span class="text-sm">Staff / Faculty</span>
                    </label>
                </div>
            </div>

            <div x-show="borrowerType === 'student'">
                <label for="student_id" class="form-label required">Select Student</label>
                <select name="student_id" id="student_id" class="form-select w-full">
                    <option value="">-- Choose Student --</option>
                    @foreach ($students as $st)
                        <option value="{{ $st->id }}" {{ old('student_id') == $st->id ? 'selected' : '' }}>
                            {{ $st->fullName() }} ({{ $st->admission_no }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div x-show="borrowerType === 'staff'" x-cloak>
                <label for="staff_id" class="form-label required">Select Staff Member</label>
                <select name="staff_id" id="staff_id" class="form-select w-full">
                    <option value="">-- Choose Staff Member --</option>
                    @foreach ($staffMembers as $sm)
                        <option value="{{ $sm->id }}" {{ old('staff_id') == $sm->id ? 'selected' : '' }}>
                            {{ $sm->name }} ({{ $sm->designation }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="issued_at" class="form-label required">Issue Date (AD)</label>
                    <input type="date" name="issued_at" id="issued_at" value="{{ old('issued_at', today()->toDateString()) }}" class="form-input w-full" required>
                </div>
                <div>
                    <label for="due_at" class="form-label required">Due Date (AD)</label>
                    <input type="date" name="due_at" id="due_at" value="{{ old('due_at', today()->addDays(14)->toDateString()) }}" class="form-input w-full" required>
                </div>
            </div>

            <div>
                <label for="notes" class="form-label">Notes (Optional)</label>
                <textarea name="notes" id="notes" rows="2" class="form-input w-full" placeholder="Condition of book, special permissions...">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.library.issues') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Confirm Issue</button>
            </div>
        </form>
    </div>
@endsection
