{{--
    A group of sidebar links (x-admin.shell). A collapsible group is a button with the group's icon that folds
    its links away; it remembers that in the browser (navGroup in admin.js) and is always open while one of its
    pages is current. "sub" lists links indented under the link above (console: schools by status).
--}}
@props(['id', 'label' => null, 'icon' => null, 'collapsible' => false, 'open' => true, 'active' => false, 'badge' => 0, 'sub' => false])
@if ($collapsible)
    <div x-data="navGroup(@js('admin-nav:'.$id), @js($open), @js($active))" data-nav-key="{{ 'admin-nav:'.$id }}" class="mt-0.5">
        <button type="button" @click="toggle()" :aria-expanded="open.toString()" aria-controls="{{ $id }}" aria-expanded="{{ $open ? 'true' : 'false' }}"
                @class([
                    'group flex w-full items-center gap-3 rounded-(--radius-control) px-3 py-2 text-sm font-medium transition-colors duration-150 hover:bg-white/5 hover:text-white active:bg-white/10',
                    'text-white' => $active,
                ])>
            @if ($icon)
                <x-dynamic-component :component="'heroicon-o-'.$icon" @class(['size-5 shrink-0', 'text-gold' => $active, 'text-white/55' => ! $active]) aria-hidden="true" />
            @endif
            <span class="min-w-0 flex-1 truncate text-left">{{ $label }}</span>
            @if ($badge)
                <span x-show="! open" x-transition.opacity.duration.150ms class="rounded-full bg-gold px-1.5 text-xs font-semibold text-brand-900 tabular-nums">{{ $badge }}<span class="sr-only"> {{ __('new') }}</span></span>
            @endif
            <x-heroicon-m-chevron-right class="size-4 shrink-0 text-white/40 transition-transform duration-200 group-aria-expanded:rotate-90" aria-hidden="true" />
        </button>
@elseif ($label)
    <p class="mt-5 mb-1.5 px-3 text-xs font-medium text-white/50">{{ $label }}</p>
@endif
<ul id="{{ $id }}" {{ $attributes->class(['space-y-0.5', 'mt-0.5 mb-1.5 ml-[1.375rem] border-l border-white/10 pl-2.5' => $sub]) }}
    @if ($collapsible) x-show="open" x-collapse.duration.200ms @unless ($open) x-cloak @endunless @endif>
    {{ $slot }}
</ul>
@if ($collapsible)
    </div>
@endif
