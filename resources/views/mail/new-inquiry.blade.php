<x-mail::message>
# {{ $isAdmission ? 'New admission inquiry' : 'New contact message' }}

Reference: **{{ $inquiry->reference }}**

<x-mail::table>
| | |
|:--|:--|
@if ($isAdmission)
| Parent / guardian | {{ $inquiry->guardian_name }} |
| Student | {{ $inquiry->student_name }} |
| Applying for | {{ $inquiry->applying_grade }} |
| Previous school | {{ $inquiry->previous_school ?: '–' }} |
@else
| Name | {{ $inquiry->name }} |
| Subject | {{ $inquiry->subject }} |
@endif
| Phone | {{ $inquiry->phone ?: '–' }} |
| Email | {{ $inquiry->email ?: '–' }} |
| Received | {{ \App\Support\NepaliDate::format($inquiry->created_at, 'both', true) }} |
</x-mail::table>

@if ($inquiry->message)
**Message**

{{ $inquiry->message }}
@endif

<x-mail::button :url="$adminUrl">
Open in the admin panel
</x-mail::button>

{{ $site['school_name'] }} website
</x-mail::message>
