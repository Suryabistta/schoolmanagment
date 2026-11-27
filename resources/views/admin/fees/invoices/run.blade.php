@extends('layouts.admin')

@section('title', __('Generating invoices: :period', ['period' => $run->periodLabel()]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Fees'), 'url' => route('admin.fees.index')],
        ['label' => __('Invoices'), 'url' => route('admin.fees.invoices.index')],
        ['label' => __('Generate'), 'url' => route('admin.fees.invoices.create')],
        ['label' => $run->periodLabel()],
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Invoices for :period', ['period' => $run->periodLabel()])" :description="($run->schoolClass?->label() ?? __('Whole school')) . ' · ' . $run->academicYear?->name . ' · ' . __('due :date', ['date' => \App\Support\NepaliDate::format($run->due_on)])" />
    @include('admin.fees._nav')

    <section class="panel max-w-xl p-5 sm:p-6" aria-labelledby="h-run">
        <h2 id="h-run" class="font-semibold text-ink">
            @if ($run->status === \App\Models\Fees\FeeInvoiceRun::COMPLETED)
                {{ __('Done') }}
            @elseif ($run->status === \App\Models\Fees\FeeInvoiceRun::FAILED)
                {{ __('Generation stopped') }}
            @elseif ($run->status === \App\Models\Fees\FeeInvoiceRun::RUNNING)
                {{ __('Generating… :processed of :total', ['processed' => number_format($run->processed), 'total' => number_format($run->total)]) }}
            @else
                {{ trans_choice('Waiting to start (:count student)|Waiting to start (:count students)', $run->total, ['count' => number_format($run->total)]) }}
            @endif
        </h2>

        <div class="mt-4 h-3 overflow-hidden rounded-full bg-surface" role="progressbar" aria-label="{{ __('Students billed') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $run->percent() }}">
            <div @class(['h-full rounded-full', 'bg-rose-500' => $run->status === \App\Models\Fees\FeeInvoiceRun::FAILED, 'bg-brand' => $run->status !== \App\Models\Fees\FeeInvoiceRun::FAILED]) style="width: {{ $run->percent() }}%"></div>
        </div>

        <dl class="mt-4 grid grid-cols-3 gap-3 text-center text-sm">
            <div class="rounded-(--radius-control) bg-surface p-3">
                <dt class="text-xs text-muted">{{ __('Created') }}</dt>
                <dd class="text-lg font-bold text-ink">{{ number_format($run->created_count) }}</dd>
            </div>
            <div class="rounded-(--radius-control) bg-surface p-3">
                <dt class="text-xs text-muted">{{ __('Updated with new lines') }}</dt>
                <dd class="text-lg font-bold text-ink">{{ number_format($run->updated_count) }}</dd>
            </div>
            <div class="rounded-(--radius-control) bg-surface p-3">
                <dt class="text-xs text-muted">{{ __('Skipped') }}</dt>
                <dd class="text-lg font-bold text-ink">{{ number_format($run->skipped_count) }}</dd>
            </div>
        </dl>

        @if ($run->status === \App\Models\Fees\FeeInvoiceRun::FAILED)
            <p class="mt-4 rounded-(--radius-control) border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800" role="alert">
                {{ $run->error ?: __('The generation stopped.') }} {{ __('Invoices already made are kept. Generate the same month again to finish: it carries on safely without billing anyone twice.') }}
            </p>
        @elseif ($run->status === \App\Models\Fees\FeeInvoiceRun::QUEUED)
            <p class="mt-4 text-xs text-muted">{{ __('It starts as soon as the background worker picks it up. You can leave this page; the work carries on.') }}</p>
        @endif

        <div class="mt-5 flex flex-wrap gap-3">
            <a href="{{ route('admin.fees.invoices.index', ['month' => $run->bs_month]) }}" class="btn btn-primary">{{ __('See the invoices') }}</a>
            <a href="{{ route('admin.fees.invoices.create') }}" class="btn btn-secondary">{{ __('Generate another month') }}</a>
        </div>
        <p class="mt-4 text-xs text-muted">{{ $run->starter ? __('Started :date by :name.', ['date' => \App\Support\NepaliDate::format($run->created_at, withTime: true), 'name' => $run->starter->name]) : __('Started :date.', ['date' => \App\Support\NepaliDate::format($run->created_at, withTime: true)]) }}@if ($run->finished_at) {{ __('Finished :date.', ['date' => \App\Support\NepaliDate::format($run->finished_at, withTime: true)]) }}@endif</p>
    </section>

    @unless ($run->isFinished())
        {{-- Refresh every 3 seconds while the run is being worked on (Alpine: no inline script, for the script policy). --}}
        <div x-data x-init="setTimeout(() => window.location.reload(), 3000)" hidden></div>
    @endunless
@endsection
