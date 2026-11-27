{{--
    The header of every admin and console page, so all of them line up the same way: the title and a one-line
    description on the left, the page's actions on the right, and the module's tabs underneath
    (x-admin.subnav, from config/navigation.php "tabs"; :tabs="false" leaves them out).

    Default slot: the page's one primary action (.btn-primary), optionally after a single .btn-secondary.
    Slot "more": every other action, as .menu-item links or buttons; they open from a "More" button.
--}}
@props(['title', 'description' => null, 'tabs' => true])
<header {{ $attributes->class('page-header') }}>
    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
        <div class="min-w-0 flex-1 basis-72">
            <h1 class="page-title">{{ $title }}</h1>
            @if ($description)<p class="page-description">{{ $description }}</p>@endif
        </div>
        @if ($slot->isNotEmpty() || isset($more))
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @isset($more)
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false; $refs.button.focus()">
                        <button type="button" x-ref="button" class="btn btn-secondary" @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="true">
                            {{ __('More') }} <x-heroicon-m-chevron-down class="size-4 text-muted transition-transform duration-200" ::class="open && 'rotate-180'" aria-hidden="true" />
                        </button>
                        <div x-show="open" x-cloak
                             x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
                             class="menu-panel absolute right-0 z-30 mt-2 w-64 origin-top-right py-1">
                            {{ $more }}
                        </div>
                    </div>
                @endisset
                {{ $slot }}
            </div>
        @endif
    </div>
    @if ($tabs)
        <x-admin.subnav />
    @endif
</header>
