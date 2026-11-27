@extends('layouts.admin')

@section('title', 'Fee Collection Report')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Collection Report']]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">Fee Collection Report</h1>
            <p class="text-sm text-muted">Summary of fee receipts collected between {{ \App\Support\NepaliDate::format($from) }} and {{ \App\Support\NepaliDate::format($to) }}.</p>
        </div>
        <div>
            <a href="{{ route('admin.fees.reports.collection', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-secondary">
                <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    @include('admin.fees._nav')

    {{-- Collection Summary Cards --}}
    @php $byMethod = fn (string ...$methods) => \App\Services\Fees\Money::format((int) collect($methods)->sum(fn ($m) => (int) ($methodsTotal[$m] ?? 0))); @endphp
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="panel p-4 bg-brand-50/50 border-brand-200">
            <span class="block text-xs font-semibold uppercase tracking-wider text-brand-800">Total Collected</span>
            <span class="mt-1 block text-2xl font-extrabold text-brand-900">{{ \App\Services\Fees\Money::format((int) $totalCollected) }}</span>
            <span class="text-xs text-brand-700">All payment modes</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">Cash</span>
            <span class="mt-1 block text-xl font-bold text-ink">{{ $byMethod('cash') }}</span>
            <span class="text-xs text-muted">Counter cash, handed over daily</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">QR / Wallet</span>
            <span class="mt-1 block text-xl font-bold text-ink">{{ $byMethod('qr') }}</span>
            <span class="text-xs text-muted">Fonepay and wallets at the counter (not cash)</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">Bank Deposits / Cheques</span>
            <span class="mt-1 block text-xl font-bold text-ink">{{ $byMethod('bank', 'cheque') }}</span>
            <span class="text-xs text-muted">Verified bank receipts</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">Online (eSewa / Khalti)</span>
            <span class="mt-1 block text-xl font-bold text-ink">{{ $byMethod('esewa', 'khalti') }}</span>
            <span class="text-xs text-muted">Digital gateway payments</span>
        </div>
    </div>

    @if ($excessCount > 0)
        <div class="panel mb-4 border-violet-200 bg-violet-50 p-4 text-sm text-violet-900">
            <strong>{{ \App\Services\Fees\Money::format($excessTotal) }} received above the dues</strong> on {{ $excessCount }} receipt(s) in this period
            (included in the total above) was kept as the students' advance for their next invoices.
            <a href="{{ route('admin.fees.reports.dues') }}" class="text-link hover:underline">See advance held</a>
        </div>
    @endif
    @if ($testCount > 0)
        <div class="panel mb-4 border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            <strong>TEST:</strong> {{ $testCount }} test-mode (sandbox) payment(s) of {{ \App\Services\Fees\Money::format($testTotal) }} are listed below marked TEST.
            No real money was received; they are left out of every total and the CSV export.
        </div>
    @endif

    {{-- Filters --}}
    <div class="panel mb-6 p-4">
        <form method="GET" action="{{ route('admin.fees.reports.collection') }}" class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2">
                <label for="from" class="text-xs text-muted">From:</label>
                <input type="date" id="from" name="from" value="{{ $from->format('Y-m-d') }}" class="form-input text-xs w-auto">
            </div>
            <div class="flex items-center gap-2">
                <label for="to" class="text-xs text-muted">To:</label>
                <input type="date" id="to" name="to" value="{{ $to->format('Y-m-d') }}" class="form-input text-xs w-auto">
            </div>
            <div class="w-auto">
                <label for="collection-method" class="sr-only">Payment method</label>
                <select id="collection-method" name="method" class="form-input w-auto text-xs">
                    <option value="">All payment methods</option>
                    @foreach ($methods as $m)
                        <option value="{{ $m->value }}" @selected($method === $m->value)>{{ $m->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-auto">
                <label for="collection-collector" class="sr-only">Collector</label>
                <select id="collection-collector" name="collector" class="form-input w-auto text-xs">
                    <option value="">All collectors / online</option>
                    @foreach ($collectors as $cId => $cName)
                        <option value="{{ $cId }}" @selected($collectorId == $cId)>{{ $cName }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary text-xs">Filter</button>
            <a href="{{ route('admin.fees.reports.collection') }}" class="btn btn-secondary text-xs">Reset</a>
        </form>
    </div>

    @if ($payments->isEmpty())
        <x-admin.empty title="No collections recorded in this period" icon="calendar">
            No fee payments were recorded between {{ \App\Support\NepaliDate::format($from) }} and {{ \App\Support\NepaliDate::format($to) }}.
        </x-admin.empty>
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Receipt No</th>
                            <th scope="col" class="px-4 py-3">Date</th>
                            <th scope="col" class="px-4 py-3">Student Name</th>
                            <th scope="col" class="px-4 py-3">Admission No</th>
                            <th scope="col" class="px-4 py-3">Method</th>
                            <th scope="col" class="px-4 py-3">Reference</th>
                            <th scope="col" class="px-4 py-3">Collected By</th>
                            <th scope="col" class="px-4 py-3 text-right">Amount</th>
                            <th scope="col" class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($payments as $payment)
                            <tr class="hover:bg-surface/50 {{ $payment->isTest() ? 'opacity-60' : '' }}">
                                <td class="px-4 py-3 font-mono font-medium text-ink">
                                    {{ $payment->receipt_no }}
                                    @include('admin.fees.receipts._flags', ['receipt' => $payment])
                                </td>
                                <td class="px-4 py-3 text-muted text-xs">{{ \App\Support\NepaliDate::format($payment->paid_on) }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $payment->student?->fullName() }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-muted">{{ $payment->student?->admission_no }}</td>
                                <td class="px-4 py-3 text-xs text-muted font-medium">{{ $payment->method->shortLabel() }}</td>
                                <td class="px-4 py-3 text-xs text-muted">{{ $payment->reference ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs text-muted">{{ $payment->receiver?->name ?? 'Online Payment' }}</td>
                                <td class="px-4 py-3 text-right font-bold text-ink">{{ \App\Services\Fees\Money::format($payment->amount) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.fees.receipts.show', $payment) }}" class="text-link hover:underline text-xs" target="_blank">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($payments->hasPages())
                <div class="border-t border-line px-4 py-3">{{ $payments->links() }}</div>
            @endif
        </div>
    @endif
@endsection
