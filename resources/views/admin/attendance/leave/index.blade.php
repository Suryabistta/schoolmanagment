@extends('layouts.admin')

@section('title', __('Leave requests'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Leave requests')]]" />@endsection

@php
    $badge = ['pending' => 'bg-amber-50 text-amber-800', 'approved' => 'bg-emerald-50 text-emerald-800', 'rejected' => 'bg-red-50 text-red-800', 'cancelled' => 'bg-slate-100 text-slate-700'];
    $range = fn ($l) => \App\Support\NepaliDate::format($l->from_date).($l->days() > 1 ? ' → '.\App\Support\NepaliDate::format($l->to_date) : '');
@endphp

@section('content')
    <x-admin.page-header :title="__('Leave requests')" :description="__('Parents request leave for their children from the app; staff request their own here. Approved student leave is marked in the register automatically.')" />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section>
            <div class="mb-4 flex flex-wrap gap-2" role="tablist">
                @foreach (\App\Models\LeaveRequest::STATUSES as $key => $label)
                    <a href="{{ route('admin.attendance.leave.index', ['status' => $key]) }}" role="tab" aria-selected="{{ $status === $key ? 'true' : 'false' }}"
                       class="rounded-full px-3 py-1.5 text-sm font-medium transition-[background-color,transform] duration-150 active:scale-[0.98] {{ $status === $key ? 'bg-brand text-white' : 'bg-white text-ink ring-1 ring-line hover:bg-surface' }}">
                        {{ __($label) }} @if ($key === 'pending' && $pendingCount)<span class="ml-1 tabular-nums">({{ $pendingCount }})</span>@endif
                    </a>
                @endforeach
            </div>

            @forelse ($toReview as $leave)
                <article class="panel mb-3 p-4 sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $leave->personName() }}
                                <span class="ml-1 text-xs font-normal text-muted">
                                    @if ($leave->type === 'student')
                                        {{ $leave->student?->currentEnrollment?->section?->schoolClass?->name }} {{ $leave->student?->currentEnrollment?->section?->name }} · {{ __('Student') }}
                                    @else
                                        {{ __('Staff') }}
                                    @endif
                                </span>
                            </p>
                            <p class="mt-0.5 text-sm text-muted">{{ $range($leave) }} · {{ trans_choice(':count day|:count days', $leave->days(), ['count' => $leave->days()]) }}</p>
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
            @empty
                <x-admin.empty :title="__('No :status requests', ['status' => mb_strtolower(__(\App\Models\LeaveRequest::STATUSES[$status]))])" icon="document-text">
                    {{ $status === 'pending' ? __('Requests you can decide appear here.') : __('Nothing here yet.') }}
                </x-admin.empty>
            @endforelse
            <div class="mt-4">{{ $toReview->links() }}</div>
        </section>

        <aside class="space-y-6">
            @if ($hasStaffRecord)
                <form method="POST" action="{{ route('admin.attendance.leave.store') }}" class="panel space-y-4 p-5" x-data="{ saving: false }" @submit="saving = true">
                    @csrf
                    <h2 class="font-semibold text-ink">{{ __('Request my leave') }}</h2>
                    <x-admin.date-field name="from_date" :label="__('From date')" required />
                    <x-admin.date-field name="to_date" :label="__('To date')" required />
                    <x-admin.textarea name="reason" :label="__('Reason')" rows="3" maxlength="500" required />
                    <button type="submit" class="btn btn-primary w-full" :disabled="saving">{{ __('Send request') }}</button>
                </form>

                <section class="panel p-5">
                    <h2 class="mb-3 font-semibold text-ink">{{ __('My requests') }}</h2>
                    @forelse ($mine as $leave)
                        <div class="flex items-start justify-between gap-3 border-t border-line py-3 text-sm first:border-0 first:pt-0">
                            <div class="min-w-0">
                                <p class="text-ink">{{ $range($leave) }}</p>
                                <p class="truncate text-xs text-muted">{{ $leave->reason }}</p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="badge {{ $badge[$leave->status] }}">{{ __(\App\Models\LeaveRequest::STATUSES[$leave->status]) }}</span>
                                @if ($leave->isPending())
                                    <form method="POST" action="{{ route('admin.attendance.leave.cancel', $leave) }}">@csrf<button class="text-xs text-link hover:underline">{{ __('Cancel') }}</button></form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-muted">{{ __('No leave requested yet.') }}</p>
                    @endforelse
                </section>
            @else
                <p class="panel p-5 text-sm text-muted">{{ __('Your account is not linked to a staff record, so you cannot request leave here.') }}</p>
            @endif
        </aside>
    </div>
@endsection
