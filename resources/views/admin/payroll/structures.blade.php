@extends('layouts.admin')

@section('title', 'Staff Salary Structures')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Payroll', 'url' => route('admin.payroll.index')],
        ['label' => 'Salary Structures']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Staff Salary Structures" description="Set basic pay, allowances (dearness, HRA), and standard deductions (PF, CIT, TDS) per staff member.">
        <a href="{{ route('admin.payroll.index') }}" class="btn btn-secondary">Back to Payroll</a>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="card p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                        <th class="py-3 px-4">Staff Member</th>
                        <th class="py-3 px-4">Designation</th>
                        <th class="py-3 px-4 text-right">Basic Salary</th>
                        <th class="py-3 px-4 text-right">Allowances</th>
                        <th class="py-3 px-4 text-right">Deductions</th>
                        <th class="py-3 px-4 text-right">Est. Net Salary</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($staffMembers as $staff)
                        @php
                            $st = $structures->get($staff->id);
                        @endphp
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-3 px-4 font-medium text-slate-800">
                                {{ $staff->name }}
                            </td>
                            <td class="py-3 px-4 text-xs text-muted">
                                {{ $staff->designation }} ({{ $staff->department }})
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-xs">
                                {{ $st ? 'Rs. ' . number_format($st->basic_salary, 2) : 'Not configured' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-xs text-emerald-700">
                                {{ $st ? '+ Rs. ' . number_format($st->dearness_allowance + $st->hra_allowance + $st->other_allowance, 2) : '—' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-xs text-rose-700">
                                {{ $st ? '- Rs. ' . number_format($st->pf_deduction + $st->cit_deduction + $st->tax_deduction, 2) : '—' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-slate-900">
                                {{ $st ? 'Rs. ' . number_format($st->netSalary(), 2) : '—' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if ($st && $st->status === 'active')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700">Active</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600">Pending</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('admin.payroll.structures.edit', $staff) }}" class="btn btn-secondary text-xs py-1 px-2.5">
                                    {{ $st ? 'Edit Structure' : 'Set Salary' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-muted">No staff members found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
