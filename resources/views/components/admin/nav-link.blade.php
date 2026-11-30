{{--
    One sidebar link (x-admin.shell). "badge" is a gold count of new items (inquiries); "count" is a quiet
    total (console: schools per status). "sub" is a link inside a group: indented under the group, no icon.
--}}
@props(['href', 'icon' => null, 'active' => false, 'badge' => 0, 'count' => null, 'sub' => false])
<li>
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif
       {{ $attributes->class([
           'flex items-center gap-3 rounded-(--radius-control) px-3 text-sm transition-colors duration-150 active:bg-white/15',
           'py-2 font-medium' => ! $sub,
           'py-1.5' => $sub,
           'bg-white/10 text-white' => $active,
           'font-medium' => $active && $sub,
           'hover:bg-white/5 hover:text-white' => ! $active,
       ]) }}>
        @if ($icon && ! $sub)
            <x-dynamic-component :component="'heroicon-o-'.$icon" @class(['size-5 shrink-0', 'text-gold' => $active, 'text-white/55' => ! $active]) aria-hidden="true" />
        @endif
        <span class="min-w-0 flex-1 truncate">{{ $slot }}</span>
        @if ($badge)
            <span class="rounded-full bg-gold px-1.5 text-xs font-semibold text-brand-900 tabular-nums" aria-label="{{ __(':count new', ['count' => $badge]) }}">{{ $badge }}</span>
        @elseif ($count !== null)
            <span class="rounded-full bg-white/10 px-1.5 text-xs text-white/75 tabular-nums">{{ $count }}</span>
        @endif
    </a>
</li>
