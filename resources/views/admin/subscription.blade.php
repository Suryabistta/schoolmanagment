@extends('layouts.admin')

@section('title', 'Subscription')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Subscription']]" />@endsection

@section('content')
    <x-admin.page-header title="Subscription" description="Your plan and invoices from the platform." />

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="panel p-5"><p class="text-sm text-muted">Plan</p><p class="mt-1 text-lg font-semibold text-ink">{{ $school->plan?->name ?? '—' }}</p>
            @if ($school->plan?->price_npr)<p class="text-sm text-muted">Rs. {{ number_format($school->plan->price_npr) }} / {{ $school->plan->billing_cycle === 'monthly' ? 'month' : 'year' }}</p>@endif</div>
        <div class="panel p-5"><p class="text-sm text-muted">Status</p><p class="mt-1 text-lg font-semibold text-ink">{{ $school->status->label() }}</p>
            @if ($trialDaysLeft !== null)<p class="text-sm {{ $trialDaysLeft < 0 ? 'text-red-700' : 'text-muted' }}">{{ $trialDaysLeft >= 0 ? "Trial ends in {$trialDaysLeft} days" : 'Trial ended '.abs($trialDaysLeft).' days ago' }}</p>@endif</div>
        <div class="panel p-5"><p class="text-sm text-muted">Unpaid</p><p class="mt-1 text-lg font-semibold text-ink">{{ \App\Services\Fees\Money::format($invoices->where('status', 'unpaid')->sum('amount')) }}</p></div>
    </div>

    <h2 class="mt-8 mb-3 font-semibold text-ink">Invoices</h2>
    @if ($invoices->isEmpty())
        <x-admin.empty title="No invoices yet" icon="document-text" />
    @else
        <x-admin.table>
            <x-slot:head><tr><th class="px-4 py-3 font-medium">Invoice</th><th class="px-4 py-3 font-medium">Period</th><th class="px-4 py-3 text-right font-medium">Amount</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3"></th></tr></x-slot:head>
            @foreach ($invoices as $invoice)
                <tr>
                    <td class="px-4 py-3"><span class="font-medium text-ink">{{ $invoice->invoice_no }}</span><span class="block text-xs text-muted">{{ $invoice->description }}</span></td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted">{{ $invoice->period_start->format('d M Y') }} – {{ $invoice->period_end->format('d M Y') }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ \App\Services\Fees\Money::format($invoice->amount) }}</td>
                    <td class="px-4 py-3">{{ $invoice->status === 'paid' ? 'Paid '.$invoice->paid_on?->format('d M Y') : ($invoice->isOverdue() ? 'Overdue' : 'Due '.$invoice->due_on->format('d M Y')) }}</td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('admin.subscription.pdf', $invoice) }}" class="text-link hover:underline">PDF</a></td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
    <p class="mt-6 text-sm text-muted">To pay or change plan, contact the platform team{{ config('mail.from.address') ? ' at '.config('mail.from.address') : '' }}.</p>
@endsection
