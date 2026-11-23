<x-mail::message>
# {{ $announcement->title }}

{{ $announcement->body }}

Thank you,<br>
{{ config('app.name') }}
</x-mail::message>
