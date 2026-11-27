@extends('layouts.console')

@section('title', $school->name)
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Schools'), 'url' => route('console.schools.index')], ['label' => $school->name]]" />@endsection

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $school->name }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-3 text-sm text-muted">
                @include('console.schools.status', ['status' => $school->status])
                <a href="{{ $school->url() }}" target="_blank" class="text-link hover:underline">{{ $school->canonicalHost() }}</a>
                <span>{{ __('Plan: :plan', ['plan' => $school->plan?->name ?? __('None')]) }}</span>
                @if ($school->trial_ends_at)<span>{{ __('Trial ends :date', ['date' => \App\Support\NepaliDate::format($school->trial_ends_at)]) }}</span>@endif
                @if ($school->suspension_reason === 'trial_expired')<span class="text-red-700">{{ __('Suspended: trial ended unpaid') }}</span>@endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('console.schools.support', $school) }}" target="_blank"
                  data-confirm="{{ __('Open this school\'s admin as its school admin? Read-only, for :minutes minutes, recorded in the school\'s audit log.', ['minutes' => \App\Services\Platform\SupportSession::MAX_MINUTES]) }}">
                @csrf
                <button class="btn btn-secondary">{{ __('Open admin as support') }}</button>
            </form>
            <a href="{{ route('console.schools.edit', $school) }}" class="btn btn-secondary">{{ __('Edit school') }}</a>
        </div>
    </div>

    @if ($school->isClosed())
        <section class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-(--radius-card) border border-red-200 bg-red-50 p-5" aria-labelledby="h-closed">
            <div>
                <h2 id="h-closed" class="font-semibold text-red-900">{{ __('This school is closed') }}</h2>
                <p class="mt-1 text-sm text-red-900">
                    {{ __('Closed :date by :name.', ['date' => \App\Support\NepaliDate::format($school->closed_at), 'name' => $school->closer?->name ?? __('removed user')]) }}
                    {{ __('Its website, admin panel and app are offline. All its data and files will be deleted for good on :date.', ['date' => \App\Support\NepaliDate::format($school->purge_after)]) }}
                    @if ($school->close_reason)<span class="block">{{ __('Reason: :reason', ['reason' => $school->close_reason]) }}</span>@endif
                </p>
            </div>
            <form method="POST" action="{{ route('console.schools.reopen', $school) }}" data-confirm="{{ __('Reopen :school? Its website, admin panel and app work again and nothing is deleted.', ['school' => $school->name]) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-primary">{{ __('Reopen school') }}</button>
            </form>
        </section>
    @endif

    {{-- Modules --}}
    <form method="POST" action="{{ route('console.schools.modules.update', $school) }}" class="panel mt-8 p-5 sm:p-6">
        @csrf
        @method('PUT')
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-semibold text-ink">{{ __('Modules') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('"Plan" follows the school\'s plan. "On" or "Off" overrides it for this school only. Turning a module off hides it but keeps its data.') }}</p>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('Save modules') }}</button>
        </div>

        @foreach ($catalogue as $group => $modules)
            <h3 class="mt-6 text-sm font-semibold text-muted">{{ __($group) }}</h3>
            <ul class="mt-2 divide-y divide-line rounded-(--radius-control) border border-line">
                @foreach ($modules as $key => $module)
                    @php
                        $isOn = in_array($key, $enabled, true);
                        $locked = ($module['core'] ?? false) || ($module['available'] ?? true) === false;
                        $choice = isset($overrides[$key]) ? ($overrides[$key] ? 'on' : 'off') : 'plan';
                        $inPlan = in_array($key, $school->plan?->modules ?? [], true);
                        $needs = collect($module['depends'] ?? [])->map(fn ($d) => __(config("modules.$d.name")))->join(', ');
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="font-medium text-ink">{{ __($module['name']) }}</p>
                            <p class="text-xs text-muted">
                                @if ($module['core'] ?? false) {{ __('Always on') }}
                                @elseif (($module['available'] ?? true) === false) {{ __('Coming soon') }}
                                @elseif ($needs !== '') {{ $inPlan ? __('Included in plan, needs :modules', ['modules' => $needs]) : __('Not in plan, needs :modules', ['modules' => $needs]) }}
                                @else {{ $inPlan ? __('Included in plan') : __('Not in plan') }}
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span @class(['text-xs font-medium', 'text-emerald-700' => $isOn, 'text-slate-400' => ! $isOn])>{{ $isOn ? __('Enabled') : __('Disabled') }}</span>
                            @unless ($locked)
                                <fieldset class="flex overflow-hidden rounded-(--radius-control) border border-slate-300 text-xs">
                                    <legend class="sr-only">{{ __($module['name']) }}</legend>
                                    @foreach (['plan' => __('Plan'), 'on' => __('On'), 'off' => __('Off')] as $value => $label)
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
        <h2 class="font-semibold text-ink">{{ __('Web addresses') }}</h2>
        <p class="mt-1 text-sm text-muted">
            {!! __('Always available at <strong class="text-ink">:host</strong>.', ['host' => e($school->subdomainHost())]) !!}
            @if (config('tenancy.server_ip'))
                {!! __('For a custom domain, add a CNAME record pointing to <code class="rounded bg-surface px-1">:target</code>, or an A record to <code class="rounded bg-surface px-1">:ip</code> for a domain without "www".', ['target' => e(config('tenancy.cname_target')), 'ip' => e(config('tenancy.server_ip'))]) !!}
            @else
                {!! __('For a custom domain, add a CNAME record pointing to <code class="rounded bg-surface px-1">:target</code>.', ['target' => e(config('tenancy.cname_target'))]) !!}
            @endif
        </p>

        @if ($school->domains->isNotEmpty())
            <ul class="mt-5 divide-y divide-line rounded-(--radius-control) border border-line">
                @foreach ($school->domains as $domain)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <p class="font-medium text-ink">{{ $domain->domain }} @if ($domain->is_primary)<span class="ml-1 rounded-full bg-brand-50 px-2 py-0.5 text-xs text-brand">{{ __('Main address') }}</span>@endif</p>
                            <p class="text-xs {{ $domain->isVerified() ? 'text-emerald-700' : 'text-amber-700' }}">
                                @if ($domain->last_checked_at)
                                    {{ $domain->isVerified() ? __('Verified, last checked :time', ['time' => $domain->last_checked_at->diffForHumans()]) : __('Waiting for DNS, last checked :time', ['time' => $domain->last_checked_at->diffForHumans()]) }}
                                @else
                                    {{ $domain->isVerified() ? __('Verified') : __('Waiting for DNS') }}
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @unless ($domain->isVerified())
                                <form method="POST" action="{{ route('console.schools.domains.verify', [$school, $domain]) }}">@csrf<button class="btn btn-secondary">{{ __('Check DNS') }}</button></form>
                                <form method="POST" action="{{ route('console.schools.domains.verify', [$school, $domain]) }}">@csrf<input type="hidden" name="manual" value="1"><button class="btn btn-secondary">{{ __('Mark verified') }}</button></form>
                            @endunless
                            @if ($domain->isVerified() && ! $domain->is_primary)
                                <form method="POST" action="{{ route('console.schools.domains.primary', [$school, $domain]) }}">@csrf<button class="btn btn-secondary">{{ __('Make main address') }}</button></form>
                            @endif
                            <form method="POST" action="{{ route('console.schools.domains.destroy', [$school, $domain]) }}" data-confirm="{{ __('Remove :domain? Visitors using it will no longer reach this school.', ['domain' => $domain->domain]) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-secondary text-red-700">{{ __('Remove') }}</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('console.schools.domains.store', $school) }}" class="mt-5 flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-64 flex-1"><x-admin.field name="domain" :label="__('Add a custom domain')" placeholder="www.school.edu.np" /></div>
            <button type="submit" class="btn btn-primary">{{ __('Add domain') }}</button>
        </form>
    </section>

    {{-- Support access --}}
    <section class="panel mt-8 p-5 sm:p-6">
        <h2 class="font-semibold text-ink">{{ __('Support access') }}</h2>
        <p class="mt-1 text-sm text-muted">{{ __('Everything platform staff did in this school\'s admin through "Open admin as support" (read-only, :minutes minutes at most). The school sees the same entries in its activity log.', ['minutes' => \App\Services\Platform\SupportSession::MAX_MINUTES]) }}</p>
        @if ($supportLog->isEmpty())
            <p class="mt-5 text-sm text-muted">{{ __('No support sessions yet.') }}</p>
        @else
            <div class="table-stack mt-5 overflow-x-auto">
                <table class="w-full min-w-[36rem] text-left text-sm">
                    <thead class="text-xs text-muted"><tr><th class="py-2 pr-3 font-medium">{{ __('When') }}</th><th class="py-2 pr-3 font-medium">{{ __('Who') }}</th><th class="py-2 pr-3 font-medium">{{ __('What') }}</th></tr></thead>
                    <tbody>
                        @foreach ($supportLog as $log)
                            <tr class="border-t border-line align-top">
                                <td class="py-3 pr-3 whitespace-nowrap text-muted" title="{{ $log->created_at }}">{{ $log->created_at->diffForHumans() }}</td>
                                <td class="py-3 pr-3">{{ $log->user?->name ?? __('System') }}<span class="block text-xs text-red-700">{{ __('via platform support (:name)', ['name' => $log->supportUser?->name ?? __('removed user')]) }}</span></td>
                                <td class="py-3 pr-3">{{ \Illuminate\Support\Str::ucfirst(str_replace(['_', '.'], ' ', $log->action)) }}@if (($log->changes['reason'] ?? null) === 'expired') <span class="text-xs text-muted">{{ __('(time limit reached)') }}</span>@endif</td>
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
                <h2 class="font-semibold text-ink">{{ __('Billing') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('Invoices for this school\'s plan. Paying an invoice ends a trial and lifts a trial suspension.') }}</p>
            </div>
            <button type="button" class="btn btn-secondary" @click="open = !open">{{ __('New invoice') }}</button>
        </div>

        <form method="POST" action="{{ route('console.schools.invoices.store', $school) }}" x-show="open" x-cloak x-transition:enter.opacity.duration.150ms class="mt-5 grid grid-cols-1 gap-4 rounded-(--radius-card) bg-surface p-4 sm:grid-cols-2">
            @csrf
            <div class="sm:col-span-2"><label class="form-label" for="inv-desc">{{ __('Description') }}</label><input id="inv-desc" name="description" class="form-input" required maxlength="255" value="{{ old('description', $suggestion['description']) }}"></div>
            <x-admin.date-field name="period_start" id="inv-start" :label="__('Period from')" :value="$suggestion['period_start']" required />
            <x-admin.date-field name="period_end" id="inv-end" :label="__('Period to')" :value="$suggestion['period_end']" required />
            <div><label class="form-label" for="inv-amount">{{ __('Amount (Rs.)') }}</label><input id="inv-amount" type="number" min="0" step="0.01" name="amount_rupees" class="form-input" required value="{{ old('amount_rupees', $suggestion['amount_rupees']) }}"></div>
            <x-admin.date-field name="due_on" id="inv-due" :label="__('Due on')" :value="$suggestion['due_on']" required />
            <div class="sm:col-span-2"><label class="form-label" for="inv-notes">{{ __('Notes (optional)') }}</label><textarea id="inv-notes" name="notes" rows="2" class="form-input" maxlength="1000">{{ old('notes') }}</textarea></div>
            <div class="sm:col-span-2"><button class="btn btn-primary">{{ __('Create invoice') }}</button></div>
        </form>

        @if ($invoices->isEmpty())
            <p class="mt-5 text-sm text-muted">{{ __('No invoices yet.') }}</p>
        @else
            <div class="table-stack mt-5 overflow-x-auto">
                <table class="w-full min-w-[40rem] text-left text-sm">
                    <thead class="text-xs text-muted"><tr><th class="py-2 pr-3 font-medium">{{ __('Invoice') }}</th><th class="py-2 pr-3 font-medium">{{ __('Period') }}</th><th class="py-2 pr-3 text-right font-medium">{{ __('Amount') }}</th><th class="py-2 pr-3 font-medium">{{ __('Status') }}</th><th class="py-2"></th></tr></thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr class="border-t border-line align-top">
                                <td class="py-3 pr-3"><span class="font-medium text-ink">{{ $invoice->invoice_no }}</span><span class="block text-xs text-muted">{{ $invoice->description }}</span></td>
                                <td class="py-3 pr-3 whitespace-nowrap text-muted">{{ \App\Support\NepaliDate::format($invoice->period_start) }} – {{ \App\Support\NepaliDate::format($invoice->period_end) }}</td>
                                <td class="py-3 pr-3 text-right tabular-nums">{{ \App\Services\Fees\Money::format($invoice->amount) }}</td>
                                <td class="py-3 pr-3">
                                    @php($cls = ['paid' => 'bg-emerald-50 text-emerald-800', 'void' => 'bg-slate-100 text-slate-600'][$invoice->status] ?? ($invoice->isOverdue() ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-800'))
                                    <span class="badge {{ $cls }}">{{ $invoice->isOverdue() ? __('Overdue') : __(ucfirst($invoice->status)) }}</span>
                                    <span class="block text-xs text-muted">{{ $invoice->paid_on ? __('Paid :date', ['date' => \App\Support\NepaliDate::format($invoice->paid_on)]) : __('Due :date', ['date' => \App\Support\NepaliDate::format($invoice->due_on)]) }}</span>
                                </td>
                                <td class="py-3 text-right whitespace-nowrap" x-data="{ pay: false }">
                                    <a href="{{ route('console.schools.invoices.pdf', [$school, $invoice]) }}" class="text-link hover:underline">PDF</a>
                                    @if ($invoice->status === 'unpaid')
                                        <button type="button" class="ml-3 text-link hover:underline" @click="pay = !pay">{{ __('Mark paid') }}</button>
                                        <form method="POST" action="{{ route('console.schools.invoices.void', [$school, $invoice]) }}" class="inline" data-confirm="{{ __('Void this invoice?') }}">@csrf<button class="ml-3 text-red-700 hover:underline">{{ __('Void') }}</button></form>
                                        <form method="POST" action="{{ route('console.schools.invoices.pay', [$school, $invoice]) }}" x-show="pay" x-cloak x-transition:enter.opacity.duration.150ms class="mt-3 grid grid-cols-1 gap-2 text-left sm:grid-cols-3">
                                            @csrf
                                            <select name="payment_method" class="form-input" aria-label="{{ __('Method') }}">@foreach (\App\Models\SchoolInvoice::METHODS as $k => $v)<option value="{{ $k }}">{{ __($v) }}</option>@endforeach</select>
                                            <input name="reference" class="form-input" placeholder="{{ __('Reference') }}" maxlength="100" aria-label="{{ __('Reference') }}">
                                            <x-admin.date-field name="paid_on" :id="'paid-on-'.$invoice->id" :label="__('Paid on')" :value="today()" layout="bare" required class="sm:col-span-3" />
                                            <button class="btn btn-primary sm:col-span-3">{{ __('Record payment') }}</button>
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

    {{-- Data export --}}
    <section id="data-export" class="panel mt-8 p-5 sm:p-6" aria-labelledby="h-data-export"
             @if ($exports->contains->isInProgress()) x-data x-init="setTimeout(() => window.location.reload(), 15000)" @endif>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="max-w-2xl">
                <h2 id="h-data-export" class="font-semibold text-ink">{{ __('Data export') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('A ZIP of every record (one CSV per table), all uploaded files and a manifest. Passwords, PINs, tokens and gateway secrets are left out. Only the person who asked can download it, and it is deleted after :days days.', ['days' => config('privacy.export_keep_days')]) }}</p>
            </div>
            <form method="POST" action="{{ route('console.schools.exports.store', $school) }}">
                @csrf
                <button type="submit" class="btn btn-secondary" @disabled($exports->contains->isInProgress())>{{ __('Export all data') }}</button>
            </form>
        </div>
        @include('admin.settings.data-exports-table', ['exports' => $exports, 'downloadUrls' => $downloadUrls])
    </section>

    {{-- Close school --}}
    @unless ($school->isClosed())
        <section class="panel mt-8 border-red-200 p-5 sm:p-6" aria-labelledby="h-close" x-data="{ open: {{ $errors->close->any() ? 'true' : 'false' }} }">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="max-w-2xl">
                    <h2 id="h-close" class="font-semibold text-red-800">{{ __('Close school') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('For a school that leaves the platform. Its website, admin panel and app go offline at once, everyone is signed out and a final data export is made for you. After the grace period every record and file of the school is deleted for good. Until then you can reopen it.') }}</p>
                </div>
                <button type="button" class="btn btn-secondary text-red-700" @click="open = !open" :aria-expanded="open.toString()" aria-controls="close-form">{{ __('Close school…') }}</button>
            </div>
            <form id="close-form" method="POST" action="{{ route('console.schools.close', $school) }}" x-show="open" x-cloak x-transition:enter.opacity.duration.150ms
                  class="mt-5 grid grid-cols-1 gap-4 rounded-(--radius-card) bg-red-50 p-4 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="form-label" for="close-confirm">{!! __('Type <strong>:name</strong> to confirm', ['name' => e($school->name)]) !!}</label>
                    <input id="close-confirm" name="confirm_name" class="form-input" required autocomplete="off" value="{{ old('confirm_name') }}" @error('confirm_name', 'close') aria-invalid="true" aria-describedby="close-confirm-error" @enderror>
                    @error('confirm_name', 'close')<p id="close-confirm-error" class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="close-grace">{{ __('Delete everything after (days)') }}</label>
                    <input id="close-grace" name="grace_days" type="number" min="1" max="365" inputmode="numeric" class="form-input" required value="{{ old('grace_days', config('privacy.close_grace_days')) }}">
                    @error('grace_days', 'close')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="close-reason">{{ __('Reason (optional)') }}</label>
                    <input id="close-reason" name="reason" class="form-input" maxlength="255" value="{{ old('reason') }}">
                    @error('reason', 'close')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2"><button type="submit" class="btn btn-danger">{{ __('Close this school') }}</button></div>
            </form>
        </section>
    @endunless
@endsection
