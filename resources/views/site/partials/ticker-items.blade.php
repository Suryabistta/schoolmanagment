{{-- One copy of the home page's notice ticker. A looping ticker renders two identical copies side by side; the
     second ($copy) is only there for the seamless loop, so it is hidden from screen readers and the tab order. --}}
<ul @class(['flex items-center', 'shrink-0' => $looping, 'min-w-0 flex-1' => ! $looping, 'ticker-copy' => $copy]) @if ($copy) aria-hidden="true" @endif>
    @foreach ($notices as $notice)
        <li @class(['flex items-center gap-3 py-3 pr-6 pl-4 text-sm sm:pl-5', 'shrink-0' => $looping, 'min-w-0' => ! $looping])>
            @if ($notice->is_pinned)
                <span class="shrink-0 rounded bg-gold-soft px-1.5 py-0.5 text-xs font-medium text-brand-900">{{ __('Important') }}</span>
            @endif
            <a href="{{ route('notices.show', $notice) }}" @if ($copy) tabindex="-1" @endif
               @class(['font-medium text-ink hover:text-brand hover:underline', 'whitespace-nowrap' => $looping, 'truncate' => ! $looping])>{{ $notice->title }}</a>
            <x-site.date :date="$notice->published_at" :class="$looping ? 'shrink-0 whitespace-nowrap text-muted' : 'hidden shrink-0 whitespace-nowrap text-muted sm:inline'" />
            @if ($looping)
                <span class="ml-3 size-1.5 shrink-0 rotate-45 bg-gold" aria-hidden="true"></span>
            @endif
        </li>
    @endforeach
</ul>
