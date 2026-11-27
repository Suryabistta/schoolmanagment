{{-- GET form to switch the day (BS calendar, or AD). Choosing a date opens that day. Expects $date, $action. --}}
<form method="GET" action="{{ $action }}" class="panel mb-6 flex flex-wrap items-end gap-3 p-4">
    <x-admin.date-field name="date" id="att-date" :label="__('Date')" :value="$date" :submit="true" required class="w-full max-w-xs" />
    <button type="submit" class="btn btn-secondary">{{ __('Go') }}</button>
    <p class="w-full text-sm text-muted">{{ $date->translatedFormat('l') }}, {{ \App\Support\NepaliDate::format($date) }}</p>
</form>
