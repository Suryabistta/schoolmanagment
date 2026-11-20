@extends('layouts.admin')

@section('title', $inquiry->reference)
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => $config['title'], 'url' => route($config['route'].'.index')], ['label' => $inquiry->reference]]" />@endsection

@php $isAdmission = $type === 'admission'; @endphp

@section('content')
    <x-admin.page-header :title="$isAdmission ? $inquiry->guardian_name.' for '.$inquiry->student_name : $inquiry->subject"
                         :description="$inquiry->reference.', received '.\App\Support\NepaliDate::format($inquiry->created_at, 'both', true)">
        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $inquiry->status->badgeClasses() }}">{{ $inquiry->status->label() }}</span>
    </x-admin.page-header>

    @unless ($inquiry->notified_at)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <span>The notification email for this {{ $config['singular'] }} was not sent.</span>
            <form method="POST" action="{{ route($config['route'].'.resend', $inquiry) }}">@csrf<button class="font-semibold underline">Try again</button></form>
        </div>
    @endunless

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="panel p-5 sm:p-6">
            <dl class="grid gap-5 sm:grid-cols-2">
                @foreach (array_filter($isAdmission ? [
                    "Parent / guardian" => $inquiry->guardian_name,
                    'Student' => $inquiry->student_name,
                    'Applying for' => $inquiry->applying_grade,
                    'Previous school' => $inquiry->previous_school,
                ] : ['Name' => $inquiry->name, 'Subject' => $inquiry->subject]) as $label => $value)
                    <div><dt class="text-xs font-medium text-muted">{{ $label }}</dt><dd class="mt-0.5 text-ink">{{ $value }}</dd></div>
                @endforeach
                @if ($inquiry->phone)
                    <div><dt class="text-xs font-medium text-muted">Phone</dt><dd class="mt-0.5"><a href="tel:{{ $inquiry->phone }}" class="text-link hover:underline">{{ $inquiry->phone }}</a></dd></div>
                @endif
                @if ($inquiry->email)
                    <div><dt class="text-xs font-medium text-muted">Email</dt><dd class="mt-0.5"><a href="mailto:{{ $inquiry->email }}?subject={{ rawurlencode('Re: '.$inquiry->reference) }}" class="break-all text-link hover:underline">{{ $inquiry->email }}</a></dd></div>
                @endif
            </dl>
            @if ($inquiry->message)
                <div class="mt-6 border-t border-line pt-5">
                    <h2 class="text-xs font-medium text-muted">Message</h2>
                    <p class="mt-1 leading-relaxed whitespace-pre-line text-ink">{{ $inquiry->message }}</p>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <form method="POST" action="{{ route($config['route'].'.update', $inquiry) }}" class="panel space-y-4 p-5">
                @csrf @method('PUT')
                <x-admin.select name="status" label="Status" :value="$inquiry->status"
                                :options="collect(\App\Enums\InquiryStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
                <x-admin.textarea name="admin_notes" label="Internal notes" :value="$inquiry->admin_notes" rows="5" help="Only staff can see these notes." />
                <button type="submit" class="btn btn-primary w-full">Save</button>
                @if ($inquiry->handler)<p class="text-xs text-muted">Last updated by {{ $inquiry->handler->name }}, {{ $inquiry->updated_at->diffForHumans() }}.</p>@endif
            </form>
            @can('delete', $inquiry)
                <div class="panel p-5 text-sm">
                    <p class="text-muted">Delete this {{ $config['singular'] }} if the family asks you to remove their details.</p>
                    <x-admin.delete-button :action="route($config['route'].'.destroy', $inquiry)" :what="$inquiry->reference" class="mt-2"
                                           confirm="The details are removed permanently." label="Delete permanently" />
                </div>
            @endcan
        </div>
    </div>
@endsection
