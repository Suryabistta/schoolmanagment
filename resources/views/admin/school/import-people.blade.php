@extends('layouts.admin')

@php($isStaff = $type === 'staff')
@section('title', $isStaff ? __('Import staff') : __('Import guardians'))
@section('breadcrumbs')<x-admin.crumbs :items="[$isStaff ? ['label' => __('Staff'), 'url' => route('admin.staff.index')] : ['label' => __('Students'), 'url' => route('admin.students.index')], ['label' => __('Import')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$isStaff ? __('Import staff') : __('Import guardians')"
        :description="$isStaff ? __('Add many staff records at once from a CSV file.') : __('Link parents to existing students by admission number. A parent with the same phone is shared between siblings.')">
        <a href="{{ route($isStaff ? 'admin.staff.import' : 'admin.guardians.import', ['template' => 1]) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Download template') }}</a>
    </x-admin.page-header>

    @if (session('import_errors'))
        <div class="card mb-6 border-red-200 p-5" role="alert">
            <h2 class="card-title text-red-900">{{ __('Problems found') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-900">@foreach (session('import_errors') as $m)<li>{{ $m }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <form method="POST" action="{{ route($isStaff ? 'admin.staff.import.store' : 'admin.guardians.import.store') }}" enctype="multipart/form-data" class="card space-y-5 p-5 sm:p-6" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            <div>
                <label for="f-file" class="form-label">{{ __('CSV file') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="f-file" type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand">
                <p class="form-help">{{ __('Up to :count rows and 2 MB. In Excel use File → Save As → “CSV UTF-8”. Every row is checked first; if any row has a problem, nothing is imported.', ['count' => \App\Services\SchoolManagement\PeopleImporter::MAX_ROWS]) }}</p>
                @error('file')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            @unless ($isStaff)
                <x-admin.checkbox name="give_app_access" :label="__('Give these parents app access')" :checked="false"
                    :help="__('Creates a 6-digit app PIN for each parent who has none yet, and downloads a CSV with their PINs. Keep that file private and delete it after handing out the PINs.')" />
            @endunless
            <button type="submit" class="btn btn-primary" :disabled="saving">{{ __('Check and import') }}</button>
        </form>
        <aside class="card p-5 text-sm">
            <h2 class="card-title">{{ __('Columns') }}</h2>
            <ul class="mt-3 space-y-1 font-mono text-xs text-ink">@foreach ($columns as $c)<li>{{ $c }}</li>@endforeach</ul>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-muted">
                @if ($isStaff)
                    <li>{{ __('Only name is required') }}</li>
                    <li>{{ __('status: :values (blank = active)', ['values' => implode(', ', array_column(\App\Enums\StaffStatus::cases(), 'value'))]) }}</li>
                    <li>{{ __('Dates: AD as YYYY-MM-DD, or BS in joined_on_bs') }}</li>
                    <li>{{ __('login_email links an existing user account, e.g. a teacher\'s login') }}</li>
                    <li>{{ __('login_role makes a new sign-in account (:roles). It signs in with the row\'s email or mobile phone and is sent a link to set its password.', ['roles' => implode(', ', array_map(fn ($r) => $r->value, \App\Enums\Role::schoolRoles()))]) }}</li>
                @else
                    <li>{{ __('admission_no, guardian_name and phone are required') }}</li>
                    <li>relation: {{ implode(', ', array_keys(\App\Enums\GuardianRelation::options())) }}</li>
                    <li>{{ __('is_primary: yes or no') }}</li>
                @endif
            </ul>
        </aside>
    </div>
@endsection
