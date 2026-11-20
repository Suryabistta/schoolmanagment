{{-- GET form to switch the day: AD date or BS date (BS wins). Expects $date, $action. --}}
<form method="GET" action="{{ $action }}" class="panel mb-6 flex flex-wrap items-end gap-3 p-4">
    <div>
        <label for="att-date" class="form-label">Date (AD)</label>
        <input id="att-date" name="date" type="date" value="{{ $date->toDateString() }}" class="form-input w-auto">
    </div>
    <div>
        <label for="att-date-bs" class="form-label">or BS date</label>
        <input id="att-date-bs" name="date_bs" type="text" inputmode="numeric" placeholder="YYYY-MM-DD" maxlength="10" pattern="\d{4}-\d{1,2}-\d{1,2}" class="form-input w-36">
    </div>
    <button type="submit" class="btn btn-secondary">Go</button>
    <p class="w-full text-sm text-muted">{{ $date->format('l') }}, {{ \App\Support\NepaliDate::format($date) }}</p>
</form>
