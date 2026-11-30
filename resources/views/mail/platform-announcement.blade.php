<x-mail::message>
# {{ $announcement->title }}

{{ $announcement->body }}

{{ __('Thank you,') }}<br>
{{ config('app.name') }}
</x-mail::message>
