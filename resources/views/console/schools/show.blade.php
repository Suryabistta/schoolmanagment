@extends('layouts.console')

@section('title', $school->name)

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $school->name }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-3 text-sm text-muted">
                @include('console.schools.status', ['status' => $school->status])
                <a href="{{ $school->url() }}" target="_blank" class="text-link hover:underline">{{ $school->canonicalHost() }}</a>
                <span>Plan: {{ $school->plan?->name ?? 'None' }}</span>
                @if ($school->trial_ends_at)<span>Trial ends {{ \App\Support\NepaliDate::format($school->trial_ends_at) }}</span>@endif
                @if ($school->suspension_reason === 'trial_expired')<span class="text-red-700">Suspended: trial ended unpaid</span>@endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('console.schools.support', $school) }}" target="_blank"
                  onsubmit="return confirm('Open this school\'s admin as its school admin? Read-only, for {{ \App\Services\Platform\SupportSession::MAX_MINUTES }} minutes, recorded in the school\'s audit log.')">
                @csrf
                <button class="btn btn-secondary">Open admin as support</button>
            </form>
            <a href="{{ route('console.schools.edit', $school) }}" class="btn btn-secondary">Edit school</a>
        </div>
    </div>

    {{-- Modules --}}
    <form method="POST" action="{{ route('console.schools.modules.update', $school) }}" class="panel mt-8 p-5 sm:p-6">
        @csrf
        @method('PUT')
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-semibold text-ink">Modules</h2>
                <p class="mt-1 text-sm text-muted">"Plan" follows the school's plan. "On" or "Off" overrides it for this school only. Turning a module off hides it but keeps its data.</p>
            </div>
            <button type="submit" class="btn btn-primary">Save modules</button>
        </div>

        @foreach ($catalogue as $group => $modules)
            <h3 class="mt-6 text-sm font-semibold text-muted">{{ $group }}</h3>
            <ul class="mt-2 divide-y divide-line rounded-(--radius-control) border border-line">
                @foreach ($modules as $key => $module)
                    @php
                        $isOn = in_array($key, $enabled, true);
                        $locked = ($module['core'] ?? false) || ($module['available'] ?? true) === false;
                        $choice = isset($overrides[$key]) ? ($overrides[$key] ? 'on' : 'off') : 'plan';
                        $inPlan = in_array($key, $school->plan?->modules ?? [], true);
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="font-medium text-ink">{{ $module['name'] }}</p>
                            <p class="text-xs text-muted">
                                @if ($module['core'] ?? false) Always on
                                @elseif (($module['available'] ?? true) === false) Coming soon
                                @else {{ $inPlan ? 'Included in plan' : 'Not in plan' }}@if (! empty($module['depends'])), needs {{ collect($module['depends'])->map(fn ($d) => config("modules.$d.name"))->join(', ') }}@endif
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span @class(['text-xs font-medium', 'text-emerald-700' => $isOn, 'text-slate-400' => ! $isOn])>{{ $isOn ? 'Enabled' : 'Disabled' }}</span>
                            @unless ($locked)
                                <fieldset class="flex overflow-hidden rounded-(--radius-control) border border-slate-300 text-xs">
                                    <legend class="sr-only">{{ $module['name'] }}</legend>
                                    @foreach (['plan' => 'Plan', 'on' => 'On', 'off' => 'Off'] as $value => $label)
                                        <label class="cursor-pointer has-[:checked]:bg-brand has-[:checked]:text-white">
                                            <input type="radio" name="modules[{{ $key }}]" value="{{ $value }}" class="sr-only" @checked($choice === $value)>
                                            <span class="block px-3 py-1.5">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </fieldset>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </form>

    {{-- Domains --}}
    <section class="panel mt-8 p-5 sm:p-6">
        <h2 class="font-semibold text-ink">Web addresses</h2>
        <p class="mt-1 text-sm text-muted">
            Always available at <strong class="text-ink">{{ $school->subdomainHost() }}</strong>.
            For a custom domain, add a CNAME record pointing to <code class="rounded bg-surface px-1">{{ config('tenancy.cname_target') }}</code>@if (config('tenancy.server_ip')), or an A record to <code class="rounded bg-surface px-1">{{ config('tenancy.server_ip') }}</code> for a domain without "www"@endif.
        </p>

        @if ($school->domains->isNotEmpty())
            <ul class="mt-5 divide-y divide-line rounded-(--radius-control) border border-line">
                @foreach ($school->domains as $domain)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <p class="font-medium text-ink">{{ $domain->domain }} @if ($domain->is_primary)<span class="ml-1 rounded-full bg-brand-50 px-2 py-0.5 text-xs text-brand">Main address</span>@endif</p>
                            <p class="text-xs {{ $domain->isVerified() ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $domain->isVerified() ? 'Verified' : 'Waiting for DNS' }}@if ($domain->last_checked_at), last checked {{ $domain->last_checked_at->diffForHumans() }}@endif
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @unless ($domain->isVerified())
                                <form method="POST" action="{{ route('console.schools.domains.verify', [$school, $domain]) }}">@csrf<button class="btn btn-secondary">Check DNS</button></form>
                                <form method="POST" action="{{ route('console.schools.domains.verify', [$school, $domain]) }}">@csrf<input type="hidden" name="manual" value="1"><button class="btn btn-secondary">Mark verified</button></form>
                            @endunless
                            @if ($domain->isVerified() && ! $domain->is_primary)
                                <form method="POST" action="{{ route('console.schools.domains.primary', [$school, $domain]) }}">@csrf<button class="btn btn-secondary">Make main address</button></form>
                            @endif
                            <form method="POST" action="{{ route('console.schools.domains.destroy', [$school, $domain]) }}" onsubmit="return confirm('Remove {{ $domain->domain }}? Visitors using it will no longer reach this school.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-secondary text-red-700">Remove</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('console.schools.domains.store', $school) }}" class="mt-5 flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-64 flex-1"><x-admin.field name="domain" label="Add a custom domain" placeholder="www.school.edu.np" /></div>
            <button type="submit" class="btn btn-primary">Add domain</button>
        </form>
    </section>

    {{-- Support access --}}
    <section class="panel mt-8 p-5 sm:p-6">
        <h2 class="font-semibold text-ink">Support access</h2>
        <p class="mt-1 text-sm text-muted">Everything platform staff did in this school's admin through "Open admin as support" (read-only, {{ \App\Services\Platform\SupportSession::MAX_MINUTES }} minutes at most). The school sees the same entries in its activity log.</p>
        @if ($supportLog->isEmpty())
            <p class="mt-5 text-sm text-muted">No support sessions yet.</p>
        @else
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[36rem] text-left text-sm">
                    <thead class="text-xs text-muted"><tr><th class="py-2 pr-3 font-medium">When</th><th class="py-2 pr-3 font-medium">Who</th><th class="py-2 pr-3 font-medium">What</th></tr></thead>
                    <tbody>
                        @foreach ($supportLog as $log)
                            <tr class="border-t border-line align-top">
                                <td class="py-3 pr-3 whitespace-nowrap text-muted" title="{{ $log->created_at }}">{{ $log->created_at->diffForHumans() }}</td>
                                <td class="py-3 pr-3">{{ $log->user?->name ?? 'System' }}<span class="block text-xs text-red-700">via platform support ({{ $log->supportUser?->name ?? 'removed user' }})</span></td>
                                <td class="py-3 pr-3">{{ \Illuminate\Support\Str::ucfirst(str_replace(['_', '.'], ' ', $log->action)) }}@if (($log->changes['reason'] ?? null) === 'expired') <span class="text-xs text-muted">(time limit reached)</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Billing --}}
    <section class="panel mt-8 p-5 sm:p-6" x-data="{ open: false }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-ink">Billing</h2>
                <p class="mt-1 text-sm text-muted">Invoices for this school's plan. Paying an invoice ends a trial and lifts a trial suspension.</p>
            </div>
            <button type="button" class="btn btn-secondary" @click="open = !open">New invoice</button>
        </div>

        <form method="POST" action="{{ route('console.schools.invoices.store', $school) }}" x-show="open" x-cloak class="mt-5 grid gap-4 rounded-(--radius-card) bg-surface p-4 sm:grid-cols-2">
            @csrf
            <div class="sm:col-span-2"><label class="form-label" for="inv-desc">Description</label><input id="inv-desc" name="description" class="form-input" required maxlength="255" value="{{ old('description', $suggestion['description']) }}"></div>
            <div><label class="form-label" for="inv-start">Period from</label><input id="inv-start" type="date" name="period_start" class="form-input" required value="{{ old('period_start', $suggestion['period_start']) }}"></div>
            <div><label class="form-label" for="inv-end">Period to</label><input id="inv-end" type="date" name="period_end" class="form-input" required value="{{ old('period_end', $suggestion['period_end']) }}"></div>
            <div><label class="form-label" for="inv-amount">Amount (Rs.)</label><input id="inv-amount" type="number" min="0" step="0.01" name="amount_rupees" class="form-input" required value="{{ old('amount_rupees', $suggestion['amount_rupees']) }}"></div>
            <div><label class="form-label" for="inv-due">Due on</label><input id="inv-due" type="date" name="due_on" class="form-input" required value="{{ old('due_on', $suggestion['due_on']) }}"></div>
            <div class="sm:col-span-2"><label class="form-label" for="inv-notes">Notes (optional)</label><textarea id="inv-notes" name="notes" rows="2" class="form-input" maxlength="1000">{{ old('notes') }}</textarea></div>
            <div class="sm:col-span-2"><button class="btn btn-primary">Create invoice</button></div>
        </form>

        @if ($invoices->isEmpty())
            <p class="mt-5 text-sm text-muted">No invoices yet.</p>
        @else
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[40rem] text-left text-sm">
                    <thead class="text-xs text-muted"><tr><th class="py-2 pr-3 font-medium">Invoice</th><th class="py-2 pr-3 font-medium">Period</th><th class="py-2 pr-3 text-right font-medium">Amount</th><th class="py-2 pr-3 font-medium">Status</th><th class="py-2"></th></tr></thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr class="border-t border-line align-top">
                                <td class="py-3 pr-3"><span class="font-medium text-ink">{{ $invoice->invoice_no }}</span><span class="block text-xs text-muted">{{ $invoice->description }}</span></td>
                                <td class="py-3 pr-3 whitespace-nowrap text-muted">{{ $invoice->period_start->format('d M Y') }} – {{ $invoice->period_end->format('d M Y') }}</td>
                                <td class="py-3 pr-3 text-right tabular-nums">{{ \App\Services\Fees\Money::format($invoice->amount) }}</td>
                                <td class="py-3 pr-3">
                                    @php($cls = ['paid' => 'bg-emerald-50 text-emerald-800', 'void' => 'bg-slate-100 text-slate-600'][$invoice->status] ?? ($invoice->isOverdue() ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-800'))
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $cls }}">{{ $invoice->isOverdue() ? 'Overdue' : ucfirst($invoice->status) }}</span>
                                    <span class="block text-xs text-muted">{{ $invoice->paid_on ? 'Paid '.$invoice->paid_on->format('d M Y') : 'Due '.$invoice->due_on->format('d M Y') }}</span>
                                </td>
                                <td class="py-3 text-right whitespace-nowrap" x-data="{ pay: false }">
                                    <a href="{{ route('console.schools.invoices.pdf', [$school, $invoice]) }}" class="text-link hover:underline">PDF</a>
                                    @if ($invoice->status === 'unpaid')
                                        <button type="button" class="ml-3 text-link hover:underline" @click="pay = !pay">Mark paid</button>
                                        <form method="POST" action="{{ route('console.schools.invoices.void', [$school, $invoice]) }}" class="inline" onsubmit="return confirm('Void this invoice?')">@csrf<button class="ml-3 text-red-700 hover:underline">Void</button></form>
                                        <form method="POST" action="{{ route('console.schools.invoices.pay', [$school, $invoice]) }}" x-show="pay" x-cloak class="mt-3 grid gap-2 text-left sm:grid-cols-3">
                                            @csrf
                                            <select name="payment_method" class="form-input" aria-label="Method">@foreach (\App\Models\SchoolInvoice::METHODS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                                            <input name="reference" class="form-input" placeholder="Reference" maxlength="100" aria-label="Reference">
                                            <input type="date" name="paid_on" class="form-input" value="{{ today()->toDateString() }}" aria-label="Paid on">
                                            <button class="btn btn-primary sm:col-span-3">Record payment</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
