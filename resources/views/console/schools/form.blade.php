@extends('layouts.console')

@php $editing = $school->exists; @endphp

@section('title', $editing ? 'Edit '.$school->name : 'Add a school')

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $editing ? 'Edit '.$school->name : 'Add a school' }}</h1>

    <form method="POST" action="{{ $editing ? route('console.schools.update', $school) : route('console.schools.store') }}" class="mt-6 space-y-6" x-data="{ status: @js(old('status', $school->status?->value)) }">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="panel grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <h2 class="font-semibold text-ink sm:col-span-2">School</h2>
            <x-admin.field name="name" label="School name" :value="$school->name" required maxlength="150" />
            <div>
                <x-admin.field name="subdomain" label="Subdomain" :value="$school->subdomain" required maxlength="63" pattern="[a-z0-9-]+"
                               :help="'Website address: subdomain.'.config('tenancy.central_domain')" />
            </div>
            <div>
                <label for="f-plan_id" class="form-label">Plan <span class="text-red-600" aria-hidden="true">*</span></label>
                <select id="f-plan_id" name="plan_id" class="form-input" required>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}" @selected((int) old('plan_id', $school->plan_id) === $plan->id)>{{ $plan->name }} (NPR {{ number_format($plan->price_npr) }}/{{ $plan->billing_cycle === 'yearly' ? 'year' : 'month' }})</option>
                    @endforeach
                </select>
                @error('plan_id')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f-status" class="form-label">Status</label>
                <select id="f-status" name="status" x-model="status" class="form-input">
                    @foreach (\App\Enums\SchoolStatus::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </select>
                <p class="form-help">Suspended schools show a "temporarily unavailable" page. Their data is kept.</p>
            </div>
            <div x-show="status === 'trial'" x-cloak>
                <x-admin.field name="trial_ends_at" label="Trial ends" type="date" :value="$school->trial_ends_at?->format('Y-m-d')" />
            </div>
            <x-admin.field name="contact_email" label="Contact email" type="email" :value="$school->contact_email" />
            <x-admin.field name="contact_phone" label="Contact phone" type="tel" :value="$school->contact_phone" placeholder="98XXXXXXXX" />
            @if ($editing)
                <div class="sm:col-span-2"><x-admin.textarea name="notes" label="Internal notes" :value="$school->notes" help="Only visible in this console." /></div>
            @endif
        </section>

        @unless ($editing)
            <section class="panel grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <div class="sm:col-span-2">
                    <h2 class="font-semibold text-ink">First school admin</h2>
                    <p class="mt-1 text-sm text-muted">This person manages the school's website and its other staff accounts.</p>
                </div>
                <x-admin.field name="admin_name" label="Full name" required maxlength="100" />
                <x-admin.field name="admin_email" label="Email" type="email" required autocomplete="off" />
                <x-admin.field name="admin_password" label="Temporary password" type="password" required autocomplete="new-password"
                               help="At least 10 characters with upper and lower case letters and a number. Share it securely and ask them to change it." />
            </section>
        @endunless

        <div class="flex justify-end gap-3">
            <a href="{{ $editing ? route('console.schools.show', $school) : route('console.schools.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create school' }}</button>
        </div>
    </form>
@endsection
