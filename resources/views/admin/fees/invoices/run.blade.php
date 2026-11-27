@extends('layouts.admin')

@section('title', 'Generating invoices: ' . $run->periodLabel())
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Fees', 'url' => route('admin.fees.index')],
        ['label' => 'Invoices', 'url' => route('admin.fees.invoices.index')],
        ['label' => 'Generate', 'url' => route('admin.fees.invoices.create')],
        ['label' => $run->periodLabel()],
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="'Invoices for ' . $run->periodLabel()" :description="($run->schoolClass?->label() ?? 'Whole school') . ' · ' . $run->academicYear?->name . ' · due ' . \App\Support\NepaliDate::format($run->due_on)" />
    @include('admin.fees._nav')

    <section class="panel max-w-xl p-5 sm:p-6" aria-labelledby="h-run">
        <h2 id="h-run" class="font-semibold text-ink">
            @if ($run->status === \App\Models\Fees\FeeInvoiceRun::COMPLETED)
                Done
            @elseif ($run->status === \App\Models\Fees\FeeInvoiceRun::FAILED)
                Generation stopped
            @elseif ($run->status === \App\Models\Fees\FeeInvoiceRun::RUNNING)
                Generating… {{ number_format($run->processed) }} of {{ number_format($run->total) }}
            @else
                Waiting to start ({{ number_format($run->total) }} students)
            @endif
        </h2>

        <div class="mt-4 h-3 overflow-hidden rounded-full bg-surface" role="progressbar" aria-label="Students billed" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $run->percent() }}">
            <div @class(['h-full rounded-full', 'bg-rose-500' => $run->status === \App\Models\Fees\FeeInvoiceRun::FAILED, 'bg-brand' => $run->status !== \App\Models\Fees\FeeInvoiceRun::FAILED]) style="width: {{ $run->percent() }}%"></div>
        </div>

        <dl class="mt-4 grid grid-cols-3 gap-3 text-center text-sm">
            <div class="rounded-(--radius-control) bg-surface p-3">
                <dt class="text-xs text-muted">Created</dt>
                <dd class="text-lg font-bold text-ink">{{ number_format($run->created_count) }}</dd>
            </div>
            <div class="rounded-(--radius-control) bg-surface p-3">
                <dt class="text-xs text-muted">Updated with new lines</dt>
                <dd class="text-lg font-bold text-ink">{{ number_format($run->updated_count) }}</dd>
            </div>
            <div class="rounded-(--radius-control) bg-surface p-3">
                <dt class="text-xs text-muted">Skipped</dt>
                <dd class="text-lg font-bold text-ink">{{ number_format($run->skipped_count) }}</dd>
            </div>
        </dl>

        @if ($run->status === \App\Models\Fees\FeeInvoiceRun::FAILED)
            <p class="mt-4 rounded-(--radius-control) border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800" role="alert">
                {{ $run->error ?: 'The generation stopped.' }} Invoices already made are kept. Generate the same month again to finish: it carries on safely without billing anyone twice.
            </p>
        @elseif ($run->status === \App\Models\Fees\FeeInvoiceRun::QUEUED)
            <p class="mt-4 text-xs text-muted">It starts as soon as the background worker picks it up. You can leave this page; the work carries on.</p>
        @endif

        <div class="mt-5 flex flex-wrap gap-3">
            <a href="{{ route('admin.fees.invoices.index', ['month' => $run->bs_month]) }}" class="btn btn-primary">See the invoices</a>
            <a href="{{ route('admin.fees.invoices.create') }}" class="btn btn-secondary">Generate another month</a>
        </div>
        <p class="mt-4 text-xs text-muted">Started {{ \App\Support\NepaliDate::format($run->created_at, withTime: true) }}@if ($run->starter) by {{ $run->starter->name }}@endif.@if ($run->finished_at) Finished {{ \App\Support\NepaliDate::format($run->finished_at, withTime: true) }}.@endif</p>
    </section>

    @unless ($run->isFinished())
        {{-- Refresh while the run is being worked on. --}}
        <script>setTimeout(function () { window.location.reload(); }, 3000);</script>
    @endunless
@endsection
