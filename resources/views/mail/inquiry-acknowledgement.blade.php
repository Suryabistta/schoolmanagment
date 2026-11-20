<x-mail::message>
# Thank you, {{ $isAdmission ? $inquiry->guardian_name : $inquiry->name }}

We have received your {{ $isAdmission ? 'admission inquiry for '.$inquiry->student_name : 'message' }}.
Your reference number is **{{ $inquiry->reference }}**. Please mention it if you contact us.

Our office will get back to you as soon as possible{{ $site['office_hours'] ? ' during office hours ('.$site['office_hours'].')' : '' }}.

@if ($site['phone'])
If it is urgent, call us on {{ $site['phone'] }}.
@endif

{{ $site['school_name'] }}
</x-mail::message>
