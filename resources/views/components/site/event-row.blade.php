@props(['event'])
<article class="card-lift group relative flex gap-4 rounded-(--radius-card) border border-line bg-white p-4 sm:gap-5 sm:p-5">
    <x-site.date-badge :date="$event->starts_at" />
    <div class="min-w-0 flex-1">
        <h3 class="text-lg leading-snug font-semibold text-ink">
            <a href="{{ route('events.show', $event) }}" class="after:absolute after:inset-0 group-hover:text-brand">{{ $event->title }}</a>
        </h3>
        <ul class="mt-2 space-y-1 text-sm text-muted">
            <li class="flex items-center gap-2">
                <x-heroicon-o-clock class="size-4 shrink-0" aria-hidden="true" />
                <span>
                    {{ $event->starts_at->copy()->locale(app()->getLocale())->translatedFormat('g:i A') }}
                    @if ($event->isMultiDay()) – <x-site.date :date="$event->ends_at" mode="ad" /> @endif
                </span>
            </li>
            @if ($event->location)
                <li class="flex items-center gap-2"><x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />{{ $event->location }}</li>
            @endif
        </ul>
        @if ($event->is_cancelled)
            <p class="mt-2 text-sm font-medium text-red-700">{{ __('This event has been cancelled.') }}</p>
        @endif
    </div>
</article>
