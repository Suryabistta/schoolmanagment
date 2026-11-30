@props(['notice', 'compact' => false])
<li class="flex gap-4 py-4">
    <x-heroicon-o-document-text @class(['mt-0.5 size-5 shrink-0', 'text-gold-ink' => $notice->is_pinned, 'text-slate-400' => ! $notice->is_pinned]) aria-hidden="true" />
    <div class="min-w-0 flex-1">
        <a href="{{ route('notices.show', $notice) }}" class="font-medium leading-snug text-ink hover:text-brand">
            @if ($notice->is_pinned)<span class="sr-only">{{ __('Pinned:') }} </span>@endif{{ $notice->title }}
        </a>
        <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
            <x-site.date :date="$notice->published_at" />
            @if (! $compact && $notice->category)<span>{{ $notice->category->name }}</span>@endif
            @if ($notice->is_pinned)<span class="rounded bg-gold-soft px-1.5 py-0.5 text-xs font-medium text-brand-900">{{ __('Important') }}</span>@endif
        </p>
    </div>
    @if ($notice->attachment)
        <a href="{{ route('notices.download', $notice) }}" class="flex size-10 shrink-0 items-center justify-center rounded-(--radius-control) text-brand hover:bg-brand-50" aria-label="{{ __('Download PDF:') }} {{ $notice->title }}">
            <x-heroicon-o-arrow-down-tray class="size-5" aria-hidden="true" />
        </a>
    @endif
</li>
