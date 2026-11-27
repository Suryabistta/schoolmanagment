<x-mail::message>
# {{ $isAdmission ? __('New admission inquiry') : __('New contact message') }}

{{ __('Reference:') }} **{{ $inquiry->reference }}**

<x-mail::table>
| | |
|:--|:--|
@if ($isAdmission)
| {{ __('Parent / guardian') }} | {{ $inquiry->guardian_name }} |
| {{ __('Student') }} | {{ $inquiry->student_name }} |
| {{ __('Applying for') }} | {{ $inquiry->applying_grade }} |
| {{ __('Previous school') }} | {{ $inquiry->previous_school ?: '–' }} |
@else
| {{ __('Name') }} | {{ $inquiry->name }} |
| {{ __('Subject') }} | {{ $inquiry->subject }} |
@endif
| {{ __('Phone') }} | {{ $inquiry->phone ?: '–' }} |
| {{ __('Email') }} | {{ $inquiry->email ?: '–' }} |
| {{ __('Received') }} | {{ \App\Support\NepaliDate::format($inquiry->created_at, 'both', true) }} |
</x-mail::table>

@if ($inquiry->message)
**{{ __('Message') }}**

{{ $inquiry->message }}
@endif

<x-mail::button :url="$adminUrl">
{{ __('Open in the admin panel') }}
</x-mail::button>

{{ __(':school website', ['school' => $site['school_name']]) }}
</x-mail::message>
