{{-- Publish / unpublish link-button. $action is a PATCH route; $field/$on/$off describe the value sent. --}}
@props(['action', 'published', 'field' => 'status', 'on' => 'published', 'off' => 'draft', 'publishLabel' => 'Publish', 'unpublishLabel' => 'Unpublish'])
<form method="POST" action="{{ $action }}" class="inline">
    @csrf @method('PATCH')
    <input type="hidden" name="{{ $field }}" value="{{ $published ? $off : $on }}">
    <button type="submit" class="text-sm font-medium text-link hover:underline">{{ $published ? $unpublishLabel : $publishLabel }}</button>
</form>
