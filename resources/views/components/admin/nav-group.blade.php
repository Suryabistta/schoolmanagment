{{--
    A titled group of sidebar links (x-admin.shell). A collapsible group folds away and remembers that in
    the browser (navGroup in admin.js); it is always open while one of its pages is current. "sub" lists
    links indented under the link above (console: schools by status).
--}}
@props(['id', 'label' => null, 'collapsible' => false, 'open' => true, 'active' => false, 'badge' => 0, 'sub' => false])
@if ($collapsible)
    <div x-data="navGroup(@js('admin-nav:'.$id), @js($open), @js($active))">
        <button type="button" @click="toggle()" :aria-expanded="open.toString()" aria-controls="{{ $id }}"
                class="mt-5 mb-1.5 flex w-full items-center justify-between gap-2 rounded-(--radius-control) px-3 py-1 text-xs font-medium text-white/60 transition-colors duration-150 hover:text-white">
            <span>{{ $label }}</span>
            <span class="flex items-center gap-2">
                @if ($badge)
                    <span x-show="! open" x-transition.opacity.duration.150ms class="rounded-full bg-gold px-1.5 text-xs font-semibold text-brand-900 tabular-nums">{{ $badge }}<span class="sr-only"> {{ __('new') }}</span></span>
                @endif
                <x-heroicon-o-chevron-down class="size-4 transition-transform duration-200" ::class="open ? 'rotate-180' : ''" aria-hidden="true" />
            </span>
        </button>
@elseif ($label)
    <p class="mt-5 mb-1.5 px-3 text-xs font-medium text-white/60">{{ $label }}</p>
@endif
<ul id="{{ $id }}" {{ $attributes->class(['space-y-0.5', 'mt-0.5 mb-1 ml-5 border-l border-white/10 pl-2' => $sub]) }}
    @if ($collapsible) x-show="open" x-collapse.duration.200ms @unless ($open) x-cloak @endunless @endif>
    {{ $slot }}
</ul>
@if ($collapsible)
    </div>
@endif
