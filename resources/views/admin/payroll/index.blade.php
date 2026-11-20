@extends('layouts.admin')

@section('title', 'Staff Payroll & Payslips')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Payroll']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Staff Payroll &amp; Payslips" description="Process monthly staff salary disbursement, view payslips, and manage statutory deductions.">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.payroll.structures') }}" class="btn btn-secondary">
                <x-heroicon-o-adjustments-horizontal class="size-4 mr-1.5" />
                <span>Salary Structures</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">Total Disbursed (Paid)</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1 font-mono">
                Rs. {{ number_format($stats['total_disbursed'], 2) }}
            </p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">Pending Disbursement</p>
            <p class="text-2xl font-bold text-amber-600 mt-1 font-mono">
                Rs. {{ number_format($stats['total_pending'], 2) }}
            </p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">Paid Payslips</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">
                {{ $stats['paid_count'] }}
            </p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">Pending Payslips</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">
                {{ $stats['unpaid_count'] }}
            </p>
        </div>
    </div>

    <div class="card p-6">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
            <form method="GET" action="{{ route('admin.payroll.index') }}" class="flex items-center gap-3">
                <select name="year_bs" class="form-select text-xs font-mono">
                    @for ($y = 2080; $y <= 2085; $y++)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }} BS</option>
                    @endfor
                </select>

                <select name="month_bs" class="form-select text-xs">
                    @foreach ($months as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ $selectedMonth == $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>

                <button type="submit" class="btn btn-secondary">Switch Month</button>
            </form>

            <form method="POST" action="{{ route('admin.payroll.generate') }}" onsubmit="return confirm('Generate monthly payslips for all active staff for this month?')">
                @csrf
                <input type="hidden" name="year_bs" value="{{ $selectedYear }}">
                <input type="hidden" name="month_bs" value="{{ $selectedMonth }}">
                <button type="submit" class="btn btn-primary">
                    <x-heroicon-o-bolt class="size-4 mr-1.5" />
                    <span>Run Payroll for {{ $months[$selectedMonth] }} {{ $selectedYear }}</span>
                </button>
            </form>
        </div>

        @if ($payrolls->isEmpty())
            <div class="text-center py-12 text-muted">
                <x-heroicon-o-credit-card class="size-12 mx-auto text-slate-300 mb-3" />
                <p class="font-medium text-slate-700">No payroll generated for {{ $months[$selectedMonth] }} {{ $selectedYear }}.</p>
                <p class="text-sm mt-1">Click "Run Payroll" to generate payslips according to staff salary structures.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                            <th class="py-3 px-4">Staff Member</th>
                            <th class="py-3 px-4 text-right">Basic Salary</th>
                            <th class="py-3 px-4 text-right">Allowances</th>
                            <th class="py-3 px-4 text-right">Deductions</th>
                            <th class="py-3 px-4 text-right">Net Payable</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($payrolls as $p)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800">{{ $p->staff?->name ?? '—' }}</div>
                                    <div class="text-xs text-muted">{{ $p->staff?->designation }} ({{ $p->staff?->department }})</div>
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-xs">
                                    Rs. {{ number_format($p->basic_salary, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-xs text-emerald-700">
                                    + Rs. {{ number_format($p->total_allowance, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-xs text-rose-700">
                                    - Rs. {{ number_format($p->total_deduction, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900">
                                    Rs. {{ number_format($p->net_salary, 2) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if ($p->payment_status === 'paid')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700">Paid</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-50 text-amber-700">Unpaid</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="{{ route('admin.payroll.payslip', $p) }}" target="_blank" class="text-primary hover:underline text-xs font-medium">
                                        Payslip
                                    </a>
                                    @if ($p->payment_status === 'unpaid')
                                        <form method="POST" action="{{ route('admin.payroll.pay', $p) }}" class="inline" onsubmit="return confirm('Confirm salary payment?')">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary text-2xs py-1 px-2 text-emerald-700 border-emerald-200 hover:bg-emerald-50">
                                                Mark Paid
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
