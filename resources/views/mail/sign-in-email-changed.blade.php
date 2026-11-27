<x-mail::message>
# {{ $schoolName }}

{{ __('Namaste :name,', ['name' => $personName]) }}

{{ __('The email you use to sign in to the school admin panel was just changed. Sign-in and password reset emails no longer come to this address.') }}

{{ __('If you made this change, you can ignore this email.') }}

{{ __('If you did not, someone else may know your password. Ask your school admin to put your email back and to send you a new sign-in link straight away.') }}

{{ __('Thank you,') }}<br>
{{ $schoolName }}
</x-mail::message>
