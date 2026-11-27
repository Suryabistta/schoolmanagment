@extends('layouts.console')

@php $editing = $school->exists; @endphp

@section('title', $editing ? __('Edit :name', ['name' => $school->name]) : __('Add a school'))
@section('breadcrumbs')<x-admin.crumbs :items="$editing ? [['label' => __('Schools'), 'url' => route('console.schools.index')], ['label' => $school->name, 'url' => route('console.schools.show', $school)], ['label' => __('Edit')]] : [['label' => __('Schools'), 'url' => route('console.schools.index')], ['label' => __('Add a school')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit :name', ['name' => $school->name]) : __('Add a school')" />

    <form method="POST" action="{{ $editing ? route('console.schools.update', $school) : route('console.schools.store') }}" class="max-w-3xl"
          x-data="{ status: @js(old('status', $school->status?->value)), saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6">
            <section class="panel grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <h2 class="form-section-title sm:col-span-2">{{ __('School') }}</h2>
                <x-admin.field name="name" :label="__('School name')" :value="$school->name" required maxlength="150" />
                <div>
                    <x-admin.field name="subdomain" :label="__('Subdomain')" :value="$school->subdomain" required maxlength="63" pattern="[a-z0-9-]+"
                                   :help="__('Website address: subdomain.:domain', ['domain' => config('tenancy.central_domain')])" />
                </div>
                <div>
                    <label for="f-plan_id" class="form-label">{{ __('Plan') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                    <select id="f-plan_id" name="plan_id" class="form-select w-full" required>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected((int) old('plan_id', $school->plan_id) === $plan->id)>{{ $plan->name }} ({{ $plan->billing_cycle === 'yearly' ? __('NPR :price/year', ['price' => number_format($plan->price_npr)]) : __('NPR :price/month', ['price' => number_format($plan->price_npr)]) }})</option>
                        @endforeach
                    </select>
                    @error('plan_id')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="f-status" class="form-label">{{ __('Status') }}</label>
                    @if ($school->isClosed())
                        <p id="f-status" class="form-input bg-surface text-muted">{{ $school->status->label() }}</p>
                        <p class="form-help">{{ __('Closed schools are reopened from the school\'s page.') }}</p>
                    @else
                        <select id="f-status" name="status" x-model="status" class="form-select w-full">
                            @foreach (\App\Enums\SchoolStatus::selectable() as $case)
                                <option value="{{ $case->value }}">{{ $case->label() }}</option>
                            @endforeach
                        </select>
                        <p class="form-help">{{ __('Suspended schools show a "temporarily unavailable" page. Their data is kept.') }}</p>
                    @endif
                </div>
                <div x-show="status === 'trial'" x-cloak x-transition:enter.opacity.duration.150ms>
                    <x-admin.date-field name="trial_ends_at" :label="__('Trial ends')" :value="$school->trial_ends_at" />
                </div>
                <x-admin.field name="contact_email" :label="__('Contact email')" type="email" :value="$school->contact_email" />
                <x-admin.field name="contact_phone" :label="__('Contact phone')" type="tel" :value="$school->contact_phone" placeholder="98XXXXXXXX" />
                @if ($editing)
                    <div class="sm:col-span-2"><x-admin.textarea name="notes" :label="__('Internal notes')" :value="$school->notes" :help="__('Only visible in this console.')" /></div>
                @endif
            </section>

            @unless ($editing)
                <section class="panel grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                    <div class="sm:col-span-2">
                        <h2 class="form-section-title">{{ __('First school admin') }}</h2>
                        <p class="form-section-help">{{ __('This person manages the school\'s website and its other staff accounts.') }}</p>
                    </div>
                    <x-admin.field name="admin_name" :label="__('Full name')" required maxlength="100" />
                    <x-admin.field name="admin_email" :label="__('Email')" type="email" required autocomplete="off" />
                    <x-admin.field name="admin_password" :label="__('Temporary password')" type="password" required autocomplete="new-password"
                                   :help="__('At least 6 characters. Share it securely and ask them to change it.')" />
                </section>
            @endunless
        </div>

        <x-admin.form-actions :cancel="$editing ? route('console.schools.show', $school) : route('console.schools.index')" :submit="$editing ? __('Save changes') : __('Create school')" />
    </form>
@endsection
