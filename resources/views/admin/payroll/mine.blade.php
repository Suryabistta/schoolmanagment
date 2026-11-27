@extends('layouts.admin')

@section('title', __('My payslips'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('My payslips')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('My payslips')" :description="__('Your monthly salary slips. Open one to print or save it as PDF.')" />

    @if ($payrolls->isEmpty())
        <x-admin.empty :title="__('No payslips yet')" icon="document-text">{{ __('Payslips appear here once the school runs payroll for a month.') }}</x-admin.empty>
    @else
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($payrolls as $p)
                <a href="{{ route('admin.payroll.mine.show', $p) }}" class="panel block p-4 transition hover:border-link">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-semibold text-ink">{{ isset($months[$p->month_bs]) ? __($months[$p->month_bs]) : $p->month_bs }} {{ $p->year_bs }}</p>
                        <span class="badge {{ $p->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">
                            {{ $p->payment_status === 'paid' ? __('Paid') : __('Pending') }}
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ \App\Services\Fees\Money::rupees($p->net_salary) }}</p>
                    <p class="mt-1 text-xs text-muted">{{ __('Net pay · basic :amount', ['amount' => \App\Services\Fees\Money::rupees($p->basic_salary)]) }}</p>
                </a>
            @endforeach
        </div>
        <div class="mt-6">{{ $payrolls->links() }}</div>
    @endif
@endsection
