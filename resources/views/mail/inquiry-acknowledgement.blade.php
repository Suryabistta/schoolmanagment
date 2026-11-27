{{-- Sent to whatever address the form gave, so it repeats nothing the sender wrote (no phishing text from "the school"). --}}
<x-mail::message>
# Thank you for contacting {{ $site['school_name'] }}

We have received your {{ $isAdmission ? 'admission inquiry' : 'message' }}.
Your reference number is **{{ $inquiry->reference }}**. Please mention it if you contact us.

Our office will get back to you as soon as possible{{ $site['office_hours'] ? ' during office hours ('.$site['office_hours'].')' : '' }}.

@if ($site['phone'])
If it is urgent, call us on {{ $site['phone'] }}.
@endif

If you did not contact us, you can ignore this email.

{{ $site['school_name'] }}
</x-mail::message>
