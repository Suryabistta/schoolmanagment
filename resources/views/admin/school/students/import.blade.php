@extends('layouts.admin')

@section('title', __('Import students'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Students'), 'url' => route('admin.students.index')], ['label' => __('Import')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Import students')" :description="__('Admit many students at once from a CSV file.')">
        <a href="{{ route('admin.students.import', ['template' => 1]) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Download template') }}</a>
    </x-admin.page-header>

    @if (session('import_errors'))
        <div class="card mb-6 border-red-200 p-5" role="alert">
            <h2 class="card-title text-red-900">{{ __('Problems found') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-900">
                @foreach (session('import_errors') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <form method="POST" action="{{ route('admin.students.import.store') }}" enctype="multipart/form-data" class="card space-y-5 p-5 sm:p-6" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            <div>
                <label for="f-file" class="form-label">{{ __('CSV file') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="f-file" type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand">
                <p class="form-help">{{ __('Up to :count rows and 2 MB. In Excel use File → Save As → “CSV UTF-8” so Nepali names are kept.', ['count' => \App\Services\SchoolManagement\StudentImporter::MAX_ROWS]) }}</p>
                <p class="form-help">{{ __('Every row is checked first; if any row has a problem, nothing is imported.') }}</p>
                @error('file')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <x-admin.select name="academic_year_id" :label="__('Place students in academic year')" :options="$years" :value="$currentYearId" :placeholder="__('Do not place in classes')" :help="__('Used for the class, section and roll_no columns.')" />
            <button type="submit" class="btn btn-primary" :disabled="saving">{{ __('Check and import') }}</button>
        </form>

        <aside class="card p-5 text-sm">
            <h2 class="card-title">{{ __('Columns') }}</h2>
            <p class="mt-1 text-muted">{{ __('first_name, last_name and gender are required. A student export can be re-imported as is.') }}</p>
            <ul class="mt-3 space-y-1 font-mono text-xs text-ink">
                @foreach ($columns as $column)<li>{{ $column }}</li>@endforeach
            </ul>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-muted">
                <li>{{ __('gender: male, female or other') }}</li>
                <li>{{ __('Dates: AD as YYYY-MM-DD, or BS in the *_bs columns (e.g. 2083-01-15)') }}</li>
                <li>{{ __('class must match a class name exactly, e.g. “Grade 5” or “Grade 11 (Science)”') }}</li>
                <li>{{ __('Blank admission_no generates the next number') }}</li>
                <li>guardian_relation: {{ implode(', ', array_keys(\App\Enums\GuardianRelation::options())) }}</li>
            </ul>
        </aside>
    </div>
@endsection
