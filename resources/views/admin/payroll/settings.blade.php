@extends('layouts.admin')

@php($percent = fn (float|int $value) => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.'))
@php($rupees = fn (?int $wholeRupees) => \App\Services\Fees\Money::format($wholeRupees * 100))

@section('title', __('SSF & tax settings'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Payroll'), 'url' => route('admin.payroll.index')],
        ['label' => __('SSF & tax settings')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('SSF & tax settings')" :description="__('Social Security Fund rates for this school, and the income tax slabs payroll uses to work out TDS.')">
        <a href="{{ route('admin.payroll.index') }}" class="btn btn-secondary">{{ __('Back to payroll') }}</a>
    </x-admin.page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 max-w-5xl">
        <form method="POST" action="{{ route('admin.payroll.settings.update') }}" class="card p-6 space-y-4 h-fit">
            @csrf
            @method('PUT')
            <h2 class="text-sm font-semibold text-ink">{{ __('Social Security Fund (SSF)') }}</h2>
            <p class="text-xs text-muted">{{ __('Percent of the basic salary, for staff enrolled in SSF (tick it on their salary structure). Defaults: :employee% employee, :employer% school.', ['employee' => $percent($defaultRates['employee']), 'employer' => $percent($defaultRates['employer'])]) }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-admin.field name="ssf_employee_percent" type="number" step="0.01" min="0" max="100" required :label="__('Employee share (%)')" :value="$percent($ssfRates['employee'])" :help="__('Deducted from pay.')" />
                <x-admin.field name="ssf_employer_percent" type="number" step="0.01" min="0" max="100" required :label="__('School share (%)')" :value="$percent($ssfRates['employer'])" :help="__('Paid by the school on top of pay.')" />
            </div>
            <p class="text-2xs text-muted">{{ __('New rates apply to payslips generated or regenerated after saving. Paid payslips never change.') }}</p>
            <div class="flex justify-end border-t border-border pt-4">
                <button type="submit" class="btn btn-primary">{{ __('Save settings') }}</button>
            </div>
        </form>

        <section class="card p-6 space-y-4">
            <h2 class="text-sm font-semibold text-ink">{{ __('Income tax slabs (FY :year)', ['year' => $fiscalYear]) }}</h2>
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900" role="note">
                {{ __('Check these figures with your accountant or the Inland Revenue Department (ird.gov.np) every fiscal year. They are set by the platform in config/payroll.php; a single payslip\'s TDS can be adjusted, with a reason, from the payroll list.') }}
            </div>
            @foreach ($slabs as $assessment => $rows)
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-muted mb-2">{{ $assessment === 'couple' ? __('Couple (joint assessment)') : __('Single (individual)') }}</h3>
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-border text-muted">
                                <th class="py-1.5 pr-3 font-medium">{{ __('Annual taxable income') }}</th>
                                <th class="py-1.5 font-medium text-right">{{ __('Rate') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @php($from = 0)
                            @foreach ($rows as $slab)
                                <tr>
                                    <td class="py-1.5 pr-3 font-mono">
                                        @if ($slab['upto'] === null)
                                            {{ __('Above :amount', ['amount' => $rupees($from)]) }}
                                        @else
                                            {{ $rupees($from) }} – {{ $rupees($slab['upto']) }}
                                        @endif
                                    </td>
                                    <td class="py-1.5 text-right font-mono">
                                        {{ $percent($slab['rate']) }}%
                                        @if (! empty($slab['social_security']))
                                            <span class="block text-2xs text-muted">{{ __('social security tax; not charged to SSF contributors') }}</span>
                                        @endif
                                    </td>
                                </tr>
                                @php($from = $slab['upto'])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
            <p class="text-2xs text-muted">
                {{ __('Monthly TDS = tax on 12 months of the month\'s taxable income ÷ 12. Taxable income is gross pay plus the school\'s SSF share, less retirement contributions (SSF, PF, CIT) up to the smallest of the contributions, 1/:divisor of that income and :cap a year.', ['divisor' => $retirementDeduction['income_divisor'], 'cap' => $rupees($retirementDeduction['max_amount'])]) }}
            </p>
        </section>
    </div>
@endsection
