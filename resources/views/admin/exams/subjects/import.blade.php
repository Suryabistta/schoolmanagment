@extends('layouts.admin')

@section('title', __('Import subjects'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Subjects'), 'url' => route('admin.exams.subjects.index')], ['label' => __('Import')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Import subjects')" :description="__('Add the subjects of many classes at once from a CSV file.')">
        <x-slot:more>
            <a href="{{ route('admin.exams.subjects.import', ['export' => 1]) }}" class="menu-item"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Export current subjects') }}</a>
        </x-slot:more>
        <a href="{{ route('admin.exams.subjects.import', ['template' => 1]) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Download template') }}</a>
    </x-admin.page-header>

    @if (session('import_errors'))
        <div class="card mb-6 border-red-200 p-5" role="alert">
            <h2 class="card-title text-red-900">{{ __('Problems found') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-900">@foreach (session('import_errors') as $m)<li>{{ $m }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <form method="POST" action="{{ route('admin.exams.subjects.import.store') }}" enctype="multipart/form-data" class="card space-y-5 p-5 sm:p-6" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            <div>
                <label for="f-file" class="form-label">{{ __('CSV file') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="f-file" type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand">
                <p class="form-help">{{ __('Up to :max rows and 2 MB. In Excel use File → Save As → “CSV UTF-8” so Nepali names are kept.', ['max' => $maxRows]) }}</p>
                <p class="form-help">{{ __('Every row is checked first; if any row has a problem, nothing is imported.') }}</p>
                @error('file')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn btn-primary" :disabled="saving">{{ __('Check and import') }}</button>
        </form>
        <aside class="card p-5 text-sm">
            <h2 class="card-title">{{ __('Columns') }}</h2>
            <ul class="mt-3 space-y-1 font-mono text-xs text-ink">@foreach ($columns as $c)<li>{{ $c }}</li>@endforeach</ul>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-muted">
                <li>{{ __('class, name, credit_hours and theory_full_marks are required') }}</li>
                <li>{{ __('class: the class name as on the Classes page, e.g. "Grade 9" or "Grade 11 (Science)"') }}</li>
                <li>{{ __('kind: compulsory or elective (blank = compulsory)') }}</li>
                <li>{{ __('elective_group / elective_picks: e.g. "Optional I" and 1') }}</li>
                <li>{{ __('Blank pass marks = :pct% of the full marks', ['pct' => +config('exams.pass_percentage', 35)]) }}</li>
                <li>{{ __('Subjects a class already has (same name or code) are skipped, so the same file can be imported again') }}</li>
            </ul>
        </aside>
    </div>
@endsection
