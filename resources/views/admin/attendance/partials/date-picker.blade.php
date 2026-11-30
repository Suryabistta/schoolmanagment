{{-- GET toolbar to switch the day (BS calendar, or AD). Choosing a date opens that day. Expects $date, $action. --}}
<form method="GET" action="{{ $action }}" class="toolbar items-start">
    <x-admin.date-field name="date" id="att-date" :label="__('Date')" :value="$date" :submit="true" layout="inline" required />
    <button type="submit" class="btn btn-secondary">{{ __('Go') }}</button>
</form>
