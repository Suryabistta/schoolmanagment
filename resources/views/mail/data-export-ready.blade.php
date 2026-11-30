<x-mail::message>
# {{ $schoolName }}

{{ __('Namaste :name,', ['name' => $personName]) }}

{{ __('The export of all of :school\'s data that you asked for is ready. Sign in and download it from this page:', ['school' => $schoolName]) }}

<x-mail::button :url="$link">
{{ __('Open the download page') }}
</x-mail::button>

{{ __('Only you can download it. It will be deleted on :date.', ['date' => \App\Support\NepaliDate::format($expiresAt)]) }}

{{ __('The archive holds children\'s personal data. Keep it somewhere safe and delete copies you no longer need.') }}

{{ __('Thank you,') }}<br>
{{ config('app.name') }}
</x-mail::message>
