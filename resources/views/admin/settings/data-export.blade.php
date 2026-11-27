@extends('layouts.admin')

@section('title', __('Your school\'s data'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Website settings'), 'url' => route('admin.settings.edit')], ['label' => __('Your school\'s data')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Your school\'s data')" :description="__('Download everything the platform holds for your school, for your own records or to move to another system.')" />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="panel p-5 sm:p-6" aria-labelledby="h-exports"
                 @if ($exports->contains->isInProgress()) x-data x-init="setTimeout(() => window.location.reload(), 15000)" @endif>
            <h2 id="h-exports" class="font-semibold text-ink">{{ __('Exports') }}</h2>
            @include('admin.settings.data-exports-table', ['exports' => $exports, 'downloadUrls' => $downloadUrls])
        </section>

        <div class="space-y-5">
            <form method="POST" action="{{ route('admin.data-export.store') }}" class="panel space-y-4 p-5" x-data="{ saving: false }" @submit="saving = true">
                @csrf
                <h2 class="font-semibold text-ink">{{ __('Export all our data') }}</h2>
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
        </div>
    </div>
@endsection
