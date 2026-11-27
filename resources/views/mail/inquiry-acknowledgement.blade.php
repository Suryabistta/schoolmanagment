{{-- Sent to whatever address the form gave, so it repeats nothing the sender wrote (no phishing text from "the school"). --}}
<x-mail::message>
# {{ __('Thank you for contacting :school', ['school' => $site['school_name']]) }}

{{ $isAdmission ? __('We have received your admission inquiry.') : __('We have received your message.') }}
{{ __('Your reference number is **:reference**. Please mention it if you contact us.', ['reference' => $inquiry->reference]) }}

{{ $site['office_hours'] ? __('Our office will get back to you as soon as possible during office hours (:hours).', ['hours' => $site['office_hours']]) : __('Our office will get back to you as soon as possible.') }}

@if ($site['phone'])
{{ __('If it is urgent, call us on :phone.', ['phone' => $site['phone']]) }}
@endif

{{ __('If you did not contact us, you can ignore this email.') }}

{{ $site['school_name'] }}
</x-mail::message>
