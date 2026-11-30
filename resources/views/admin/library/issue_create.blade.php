@extends('layouts.admin')

@section('title', __('Issue a book'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Library'), 'url' => route('admin.library.index')],
        ['label' => __('Circulation'), 'url' => route('admin.library.issues')],
        ['label' => __('Issue a book')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Issue a book')" />

    <form method="POST" action="{{ route('admin.library.issues.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf

        <div class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6" x-data="{ borrowerType: @js(old('borrower_type', 'student')) }">
            <div class="sm:col-span-2">
                <x-admin.select name="book_id" :label="__('Book')" required :placeholder="__('Choose a book')"
                    :options="$books->mapWithKeys(fn ($b) => [$b->id => $b->title.' ('.__('Acc: :number | Avail: :count', ['number' => $b->accession_no, 'count' => $b->available_copies]).')'])->all()"
                    :help="$books->isEmpty() ? __('Every copy is out on loan right now.') : null" />
            </div>

            <fieldset class="sm:col-span-2">
                <legend class="form-label required">{{ __('Borrower') }}</legend>
                <div class="flex flex-wrap gap-x-6 gap-y-2">
                    @foreach (['student' => __('Student'), 'staff' => __('Staff / Faculty')] as $value => $label)
                        <label class="flex items-center gap-2 text-sm text-ink">
                            <input type="radio" name="borrower_type" value="{{ $value }}" x-model="borrowerType" class="size-4 border-slate-300 text-brand focus:ring-link/30">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('borrower_type')<p class="form-error">{{ $message }}</p>@enderror
            </fieldset>

            <div class="sm:col-span-2" x-show="borrowerType === 'student'" x-transition:enter.opacity.duration.150ms>
                <x-admin.student-picker name="student_id" for="library" :label="__('Student')" />
            </div>

            <div class="sm:col-span-2" x-show="borrowerType === 'staff'" x-cloak x-transition:enter.opacity.duration.150ms>
                <label for="staff_id" class="form-label required">{{ __('Staff member') }}</label>
                <select name="staff_id" id="staff_id" class="form-select w-full" @error('staff_id') aria-invalid="true" @enderror>
                    <option value="">{{ __('Choose a staff member') }}</option>
                    @foreach ($staffMembers as $sm)
                        <option value="{{ $sm->id }}" @selected((string) old('staff_id') === (string) $sm->id)>{{ $sm->name }} ({{ $sm->designation }})</option>
                    @endforeach
                </select>
                @error('staff_id')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <x-admin.date-field name="issued_at" id="issued_at" :label="__('Issue date')" :value="today()" required />
            <x-admin.date-field name="due_at" id="due_at" :label="__('Return by')" :value="today()->addDays(14)" required />

            <div class="sm:col-span-2">
                <x-admin.textarea name="notes" :label="__('Notes')" rows="2" :placeholder="__('Condition of book, special permissions...')" />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.library.issues')" :submit="__('Issue book')" />
    </form>
@endsection
