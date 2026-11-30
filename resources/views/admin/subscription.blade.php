@extends('layouts.admin')

@section('title', __('Subscription'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Subscription')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Subscription')" :description="__('Your plan and invoices from the platform.')" />

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Plan') }}</p>
            <p class="kpi-value text-xl leading-snug">{{ $school->plan?->name ?? '—' }}</p>
            @if ($school->plan?->price_npr)
                <p class="kpi-note">{{ $school->plan->billing_cycle === 'monthly' ? __('Rs. :amount / month', ['amount' => number_format($school->plan->price_npr)]) : __('Rs. :amount / year', ['amount' => number_format($school->plan->price_npr)]) }}</p>
            @endif
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Status') }}</p>
            <p class="kpi-value text-xl leading-snug">{{ $school->status->label() }}</p>
            @if ($trialDaysLeft !== null)
                <p @class(['kpi-note', 'font-medium text-red-700' => $trialDaysLeft < 0])>{{ $trialDaysLeft >= 0 ? trans_choice('Trial ends in :count day|Trial ends in :count days', $trialDaysLeft, ['count' => $trialDaysLeft]) : trans_choice('Trial ended :count day ago|Trial ended :count days ago', abs($trialDaysLeft), ['count' => abs($trialDaysLeft)]) }}</p>
            @endif
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Unpaid') }}</p>
            <p class="kpi-value text-xl leading-snug">{{ \App\Services\Fees\Money::format($invoices->where('status', 'unpaid')->sum('amount')) }}</p>
        </div>
    </div>

    <section aria-labelledby="h-invoices">
        <h2 id="h-invoices" class="card-title mb-3">{{ __('Invoices') }}</h2>
        @if ($invoices->isEmpty())
            <x-admin.empty :title="__('No invoices yet')" icon="document-text" />
        @else
            <x-admin.table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ __('Invoice') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Period') }}</th>
                        <th class="px-4 py-3 text-right font-medium">{{ __('Amount') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                        <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Download') }}</span></th>
                    </tr>
                </x-slot:head>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td class="px-4 py-3"><span class="font-medium text-ink">{{ $invoice->invoice_no }}</span><span class="block text-xs text-muted">{{ $invoice->description }}</span></td>
                        <td class="px-4 py-3 whitespace-nowrap text-muted">{{ \App\Support\NepaliDate::format($invoice->period_start) }} – {{ \App\Support\NepaliDate::format($invoice->period_end) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ \App\Services\Fees\Money::format($invoice->amount) }}</td>
                        <td class="px-4 py-3">
                            @if ($invoice->status === 'paid')
                                <span class="badge badge-success">{{ __('Paid :date', ['date' => \App\Support\NepaliDate::format($invoice->paid_on)]) }}</span>
                            @elseif ($invoice->isOverdue())
                                <span class="badge badge-danger">{{ __('Overdue') }}</span>
                            @else
                                <span class="badge badge-warning">{{ __('Due :date', ['date' => \App\Support\NepaliDate::format($invoice->due_on)]) }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3"><div class="flex justify-end gap-3"><a href="{{ route('admin.subscription.pdf', $invoice) }}" class="link-action">PDF</a></div></td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </section>
    <p class="mt-6 text-sm text-muted">{{ config('mail.from.address') ? __('To pay or change plan, contact the platform team at :email.', ['email' => config('mail.from.address')]) : __('To pay or change plan, contact the platform team.') }}</p>
@endsection
