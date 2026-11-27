@extends('layouts.admin')

@section('title', __('My payslips'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('My payslips')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('My payslips')" :description="__('Your monthly salary slips. Open one to print or save it as PDF.')" />

    @if ($payrolls->isEmpty())
        <x-admin.empty :title="__('No payslips yet')" icon="document-text">{{ __('Payslips appear here once the school runs payroll for a month.') }}</x-admin.empty>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($payrolls as $p)
                <a href="{{ route('admin.payroll.mine.show', $p) }}" class="card card-interactive kpi">
                    <span class="kpi-label justify-between">
                        {{ isset($months[$p->month_bs]) ? __($months[$p->month_bs]) : $p->month_bs }} {{ $p->year_bs }}
                        <span class="badge {{ $p->payment_status === 'paid' ? 'badge-success' : 'badge-warning' }}">{{ $p->payment_status === 'paid' ? __('Paid') : __('Pending') }}</span>
                    </span>
                    <span class="kpi-value whitespace-nowrap">{{ \App\Services\Fees\Money::rupees($p->net_salary) }}</span>
                    <span class="kpi-note">{{ __('Net pay · basic :amount', ['amount' => \App\Services\Fees\Money::rupees($p->basic_salary)]) }}</span>
                </a>
            @endforeach
        </div>
        @if ($payrolls->hasPages())
            <div class="mt-6">{{ $payrolls->links() }}</div>
        @endif
    @endif
@endsection
