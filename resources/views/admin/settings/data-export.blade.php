@extends('layouts.admin')

@section('title', __('Data export'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Website settings'), 'url' => route('admin.settings.edit')], ['label' => __('Data export')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Data export')" :description="__('Everything the platform holds for your school, to keep or to move to another system.')" />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
        <form method="POST" action="{{ route('admin.data-export.store') }}" class="card space-y-4 p-5 lg:order-last" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            <h2 class="card-title">{{ __('Export all our data') }}</h2>
            <ul class="list-disc space-y-1 ps-5 text-sm text-muted">
                <li>{{ __('Every record (students, guardians, staff, attendance, marks, fees, library and more) as a CSV file that opens in Excel.') }}</li>
                <li>{{ __('All uploaded photos and documents, and a list of what each file is.') }}</li>
                <li>{{ __('Passwords, app PINs and gateway or SMS secrets are never included.') }}</li>
                <li>{{ __('Only you can download it. It is deleted after :days days.', ['days' => config('privacy.export_keep_days')]) }}</li>
            </ul>
            <x-admin.field name="password" type="password" :label="__('Your password')" required autocomplete="current-password" />
            <button type="submit" class="btn btn-primary w-full" :disabled="saving" @disabled($exports->contains->isInProgress())>{{ __('Export all our data') }}</button>
            <p class="form-help">{{ __('It holds children\'s personal data: keep the file somewhere safe and delete copies you no longer need.') }}</p>
        </form>

        <section class="min-w-0" aria-labelledby="h-exports"
                 @if ($exports->contains->isInProgress()) x-data x-init="setTimeout(() => window.location.reload(), 15000)" @endif>
            <h2 id="h-exports" class="card-title mb-3">{{ __('Exports') }}</h2>
            @include('admin.settings.data-exports-table', ['exports' => $exports, 'downloadUrls' => $downloadUrls])
        </section>
    </div>
@endsection
