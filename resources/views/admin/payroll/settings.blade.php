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
    <x-admin.page-header :title="__('SSF & tax settings')" :description="__('Social Security Fund rates for this school, and the income tax slabs payroll uses to work out TDS.')" />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('admin.payroll.settings.update') }}" class="min-w-0" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            @method('PUT')
            <section class="card p-5 sm:p-6" aria-labelledby="h-ssf">
                <h2 id="h-ssf" class="form-section-title">{{ __('Social Security Fund (SSF)') }}</h2>
                <p class="form-section-help">{{ __('Percent of the basic salary, for staff enrolled in SSF (tick it on their salary structure). Defaults: :employee% employee, :employer% school.', ['employee' => $percent($defaultRates['employee']), 'employer' => $percent($defaultRates['employer'])]) }}</p>
                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.field name="ssf_employee_percent" type="number" step="0.01" min="0" max="100" required :label="__('Employee share (%)')" :value="$percent($ssfRates['employee'])" :help="__('Deducted from pay.')" />
                    <x-admin.field name="ssf_employer_percent" type="number" step="0.01" min="0" max="100" required :label="__('School share (%)')" :value="$percent($ssfRates['employer'])" :help="__('Paid by the school on top of pay.')" />
                </div>
                <p class="mt-5 border-t border-line-soft pt-4 text-xs text-muted">{{ __('New rates apply to payslips generated or regenerated after saving. Paid payslips never change.') }}</p>
            </section>
            <x-admin.form-actions :cancel="route('admin.payroll.index')" :submit="__('Save settings')" />
        </form>

        <section class="card" aria-labelledby="h-slabs">
            <div class="card-header"><h2 id="h-slabs" class="card-title">{{ __('Income tax slabs (FY :year)', ['year' => $fiscalYear]) }}</h2></div>
            <div class="space-y-5 p-5">
                <p class="rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="note">
                    {{ __('Check these figures with your accountant or the Inland Revenue Department (ird.gov.np) every fiscal year. They are set by the platform in config/payroll.php; a single payslip\'s TDS can be adjusted, with a reason, from the payroll list.') }}
                </p>
                @foreach ($slabs as $assessment => $rows)
                    <div>
                        <h3 class="text-sm font-medium text-ink">{{ $assessment === 'couple' ? __('Couple (joint assessment)') : __('Single (individual)') }}</h3>
                        <table class="mt-2 w-full text-left text-sm">
                            <thead class="border-b border-line-soft text-xs text-muted">
                                <tr>
                                    <th class="py-2 pr-3 font-medium">{{ __('Annual taxable income') }}</th>
                                    <th class="py-2 text-right font-medium">{{ __('Rate') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-soft">
                                @php($from = 0)
                                @foreach ($rows as $slab)
                                    <tr>
                                        <td class="py-2 pr-3 tabular-nums">
                                            @if ($slab['upto'] === null)
                                                {{ __('Above :amount', ['amount' => $rupees($from)]) }}
                                            @else
                                                {{ $rupees($from) }} – {{ $rupees($slab['upto']) }}
                                            @endif
                                        </td>
                                        <td class="py-2 text-right tabular-nums">
                                            <span class="font-medium text-ink">{{ $percent($slab['rate']) }}%</span>
                                            @if (! empty($slab['social_security']))
                                                <span class="block text-xs text-muted">{{ __('social security tax; not charged to SSF contributors') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @php($from = $slab['upto'])
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
                <p class="text-xs text-muted">
                    {{ __('Monthly TDS = tax on 12 months of the month\'s taxable income ÷ 12. Taxable income is gross pay plus the school\'s SSF share, less retirement contributions (SSF, PF, CIT) up to the smallest of the contributions, 1/:divisor of that income and :cap a year.', ['divisor' => $retirementDeduction['income_divisor'], 'cap' => $rupees($retirementDeduction['max_amount'])]) }}
                </p>
            </div>
        </section>
    </div>
@endsection
