{{-- Up/down reorder buttons. $action is a PATCH route accepting direction=up|down. --}}
@props(['action', 'first' => false, 'last' => false, 'label' => 'item'])
<span class="inline-flex overflow-hidden rounded-(--radius-control) border border-line">
    @foreach (['up' => ['chevron-up', $first], 'down' => ['chevron-down', $last]] as $direction => [$icon, $disabled])
        <form method="POST" action="{{ $action }}">
            @csrf @method('PATCH')
            <input type="hidden" name="direction" value="{{ $direction }}">
            <button type="submit" @disabled($disabled) class="grid size-8 place-items-center text-muted hover:bg-surface hover:text-ink disabled:opacity-30" aria-label="Move {{ $label }} {{ $direction }}">
                <x-dynamic-component :component="'heroicon-m-'.$icon" class="size-4" />
            </button>
        </form>
    @endforeach
</span>
