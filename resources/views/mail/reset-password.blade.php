<x-mail::message>
# {{ $senderName }}

{{ __('Namaste :name,', ['name' => $personName]) }}

{{ __('We received a request to reset your password. Choose a new one with the button below.') }}

<x-mail::button :url="$url">
{{ __('Choose a new password') }}
</x-mail::button>

{{ __('The link works for :minutes minutes and only once.', ['minutes' => $minutes]) }}

{{ __('Did not ask for this? You can ignore this email: your password stays the same.') }}

{{ __('Thank you,') }}<br>
{{ $senderName }}
</x-mail::message>
