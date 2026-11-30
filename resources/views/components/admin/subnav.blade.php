{{--
    The tabs of a module with several screens (config/navigation.php "tabs", App\Support\Navigation::tabs),
    under the page header. Rendered by x-admin.page-header, so every module page gets the same bar. Tabs that
    do not fit the width move into a "More" menu at the end (subnav in admin.js); the current tab always stays
    in view. Without scripts the row scrolls sideways instead.
--}}
@php($tabs = auth()->check() ? \App\Support\Navigation::tabs(auth()->user()) : null)
@if ($tabs)
    <div class="subnav" x-data="subnav">
        <nav class="subnav-list" x-ref="list" aria-label="{{ __('Sections of this page') }}">
            @foreach ($tabs as $tab)
                <a href="{{ $tab['url'] }}" class="subnav-link" data-tab @if ($tab['active'])aria-current="page"@endif>{{ $tab['label'] }}</a>
            @endforeach
        </nav>
        <div class="relative shrink-0" x-ref="more" x-show="hidden.length" x-cloak @click.outside="open = false" @keydown.escape.stop="open = false; $refs.moreButton.focus()">
            <button type="button" x-ref="moreButton" class="subnav-link flex items-center gap-1" @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="true">
                {{ __('More') }} <x-heroicon-m-chevron-down class="size-4 transition-transform duration-200" ::class="open && 'rotate-180'" aria-hidden="true" />
            </button>
            <div x-show="open" x-cloak
                 x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
                 class="menu-panel absolute right-0 z-30 mt-1 w-56 origin-top-right py-1">
                @foreach ($tabs as $index => $tab)
                    <a href="{{ $tab['url'] }}" class="menu-item" x-show="hidden.includes({{ $index }})">{{ $tab['label'] }}</a>
                @endforeach
            </div>
        </div>
    </div>
@endif
