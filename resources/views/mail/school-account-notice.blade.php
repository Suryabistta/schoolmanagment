<x-mail::message>
# {{ $school->name }}

@if ($kind === 'trial_ending')
{{ __('Your free trial ends on **:date**.', ['date' => \App\Support\NepaliDate::format($school->trial_ends_at, 'both')]) }}

{{ __('To keep your website, school admin and mobile app running without a break, please pay your first invoice or contact us to choose a plan. After the trial ends there is a :days-day grace period.', ['days' => \App\Services\Platform\SchoolBilling::TRIAL_GRACE_DAYS]) }}
@else
{{ __('Your trial and its grace period have ended, so your school website, admin panel and mobile app are paused. **No data has been deleted.**') }}

{{ __('Pay your invoice or contact us and we will switch everything back on straight away.') }}
@endif

{{ __('Thank you,') }}<br>
{{ config('app.name') }}
</x-mail::message>
