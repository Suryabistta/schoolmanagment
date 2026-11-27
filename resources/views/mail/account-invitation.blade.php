<x-mail::message>
# {{ $schoolName }}

{{ __('Namaste :name,', ['name' => $personName]) }}

{{ __('An account has been made for you in the school admin panel. Choose your own password to start using it.') }}

<x-mail::button :url="$link">
{{ __('Set my password') }}
</x-mail::button>

{{ __('The link works for :days days and only once. After that, sign in with :sign_in and your new password.', ['days' => $validDays, 'sign_in' => $signInName]) }}

{{ __('Did not expect this email? You can ignore it.') }}

{{ __('Thank you,') }}<br>
{{ $schoolName }}
</x-mail::message>
