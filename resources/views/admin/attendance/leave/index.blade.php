@extends('layouts.admin')

@section('title', __('Leave requests'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Leave requests')]]" />@endsection

@php
    $badge = ['pending' => 'badge-warning', 'approved' => 'badge-success', 'rejected' => 'badge-danger', 'cancelled' => 'badge-neutral'];
    $range = fn ($l) => \App\Support\NepaliDate::format($l->from_date).($l->days() > 1 ? ' → '.\App\Support\NepaliDate::format($l->to_date) : '');
@endphp

@section('content')
    <x-admin.page-header :title="__('Leave requests')" :description="__('Approved student leave is marked in the register automatically.')" />

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="min-w-0" aria-label="{{ __('Leave requests') }}">
            <nav class="mb-4 flex flex-wrap gap-2" aria-label="{{ __('Status') }}">
                @foreach (\App\Models\LeaveRequest::STATUSES as $key => $label)
                    <a href="{{ route('admin.attendance.leave.index', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif
                       @class([
                           'inline-flex min-h-8 items-center gap-1.5 rounded-full px-3 text-sm font-medium transition-[background-color,color,transform] duration-150 active:scale-[0.98]',
                           'bg-brand text-white' => $status === $key,
                           'bg-white text-ink ring-1 ring-line ring-inset hover:bg-surface' => $status !== $key,
                       ])>
                        {{ __($label) }}
                        @if ($key === 'pending' && $pendingCount)<span class="tabular-nums opacity-80">({{ $pendingCount }})</span>@endif
                    </a>
                @endforeach
            </nav>

            @if ($toReview->isEmpty())
                <x-admin.empty :title="__('No :status requests', ['status' => mb_strtolower(__(\App\Models\LeaveRequest::STATUSES[$status]))])" icon="document-text">
                    {{ $status === 'pending' ? __('Requests you can decide appear here.') : __('Nothing here yet.') }}
                </x-admin.empty>
            @else
                <div class="card divide-y divide-line-soft">
                    @foreach ($toReview as $leave)
                        <article class="p-5">
                            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">{{ $leave->personName() }}</p>
                                    <p class="mt-0.5 text-xs text-muted">
                                        @if ($leave->type === 'student')
                                            {{ $leave->student?->currentEnrollment?->section?->schoolClass?->name }} {{ $leave->student?->currentEnrollment?->section?->name }} · {{ __('Student') }}
                                        @else
                                            {{ __('Staff') }}
                                        @endif
                                        · {{ $range($leave) }} · {{ trans_choice(':count day|:count days', $leave->days(), ['count' => $leave->days()]) }}
                                    </p>
                                </div>
                                <span class="badge {{ $badge[$leave->status] }}">{{ __(\App\Models\LeaveRequest::STATUSES[$leave->status]) }}</span>
                            </div>
                            <p class="mt-3 text-sm text-ink">{{ $leave->reason }}</p>
                            @if ($leave->reviewer)
                                <p class="mt-2 text-xs text-muted">{{ __(':status by :name', ['status' => __(\App\Models\LeaveRequest::STATUSES[$leave->status]), 'name' => $leave->reviewer->name]) }}@if ($leave->review_note): “{{ $leave->review_note }}”@endif</p>
                            @endif
                            @if ($leave->isPending())
                                <form method="POST" action="{{ route('admin.attendance.leave.decide', $leave) }}" class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center">
                                    @csrf
                                    <label for="note-{{ $leave->id }}" class="sr-only">{{ __('Note (optional)') }}</label>
                                    <input id="note-{{ $leave->id }}" name="note" maxlength="300" placeholder="{{ __('Note (optional)') }}" class="form-input sm:flex-1">
                                    <div class="flex gap-2">
                                        <button name="decision" value="approve" class="btn btn-primary flex-1 sm:flex-none">{{ __('Approve') }}</button>
                                        <button name="decision" value="reject" class="btn btn-secondary flex-1 sm:flex-none">{{ __('Reject') }}</button>
                                    </div>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>
                @if ($toReview->hasPages())
                    <div class="mt-6">{{ $toReview->links() }}</div>
                @endif
            @endif
        </section>

        <aside class="space-y-6">
            @if ($hasStaffRecord)
                <form method="POST" action="{{ route('admin.attendance.leave.store') }}" class="card" x-data="{ saving: false }" @submit="saving = true" aria-labelledby="h-request-leave">
                    @csrf
                    <div class="card-header"><h2 id="h-request-leave" class="card-title">{{ __('Request my leave') }}</h2></div>
                    <div class="space-y-4 p-5">
                        <x-admin.date-field name="from_date" :label="__('From date')" required />
                        <x-admin.date-field name="to_date" :label="__('To date')" required />
                        <x-admin.textarea name="reason" :label="__('Reason')" rows="3" maxlength="500" required />
                        <button type="submit" class="btn btn-primary w-full" :disabled="saving">{{ __('Send request') }}</button>
                    </div>
                </form>

                <section class="card" aria-labelledby="h-my-leave">
                    <div class="card-header"><h2 id="h-my-leave" class="card-title">{{ __('My requests') }}</h2></div>
                    @if ($mine->isEmpty())
                        <p class="p-5 text-sm text-muted">{{ __('No leave requested yet.') }}</p>
                    @else
                        <ul class="divide-y divide-line-soft">
                            @foreach ($mine as $leave)
                                <li class="flex items-start justify-between gap-3 px-5 py-3 text-sm">
                                    <div class="min-w-0">
                                        <p class="text-ink">{{ $range($leave) }}</p>
                                        <p class="truncate text-xs text-muted">{{ $leave->reason }}</p>
                                    </div>
                                    <div class="flex shrink-0 flex-col items-end gap-1">
                                        <span class="badge {{ $badge[$leave->status] }}">{{ __(\App\Models\LeaveRequest::STATUSES[$leave->status]) }}</span>
                                        @if ($leave->isPending())
                                            <form method="POST" action="{{ route('admin.attendance.leave.cancel', $leave) }}">@csrf<button class="link-action text-xs">{{ __('Cancel') }}</button></form>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @else
                <p class="card p-5 text-sm text-muted">{{ __('Your account is not linked to a staff record, so you cannot request leave here.') }}</p>
            @endif
        </aside>
    </div>
@endsection
