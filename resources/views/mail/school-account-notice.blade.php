<x-mail::message>
# {{ $school->name }}

@if ($kind === 'trial_ending')
Your free trial ends on **{{ $school->trial_ends_at->format('d M Y') }}** ({{ \App\Support\NepaliDate::bs($school->trial_ends_at, 'Y-m-d') }} BS).

To keep your website, school admin and mobile app running without a break, please pay your first invoice or contact us to choose a plan. After the trial ends there is a {{ \App\Services\Platform\SchoolBilling::TRIAL_GRACE_DAYS }}-day grace period.
@else
Your trial and its grace period have ended, so your school website, admin panel and mobile app are paused. **No data has been deleted.**

Pay your invoice or contact us and we will switch everything back on straight away.
@endif

Thank you,<br>
{{ config('app.name') }}
</x-mail::message>
