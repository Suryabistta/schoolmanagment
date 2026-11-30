{{-- Up/down reorder buttons. $action is a PATCH route accepting direction=up|down. $label: translated name of the row. --}}
@props(['action', 'first' => false, 'last' => false, 'label' => null])
@php $label ??= __('item'); @endphp
<span class="inline-flex overflow-hidden rounded-(--radius-control) border border-line">
    @foreach (['up' => ['chevron-up', $first], 'down' => ['chevron-down', $last]] as $direction => [$icon, $disabled])
        <form method="POST" action="{{ $action }}">
            @csrf @method('PATCH')
            <input type="hidden" name="direction" value="{{ $direction }}">
            <button type="submit" @disabled($disabled) class="grid size-8 place-items-center text-muted transition-colors duration-150 hover:bg-surface hover:text-ink active:bg-slate-100 disabled:opacity-30" aria-label="{{ $direction === 'up' ? __('Move :label up', ['label' => $label]) : __('Move :label down', ['label' => $label]) }}">
                <x-dynamic-component :component="'heroicon-m-'.$icon" class="size-4" />
            </button>
        </form>
    @endforeach
</span>
