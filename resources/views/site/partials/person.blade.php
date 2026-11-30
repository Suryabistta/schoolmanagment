<li class="flex flex-col" x-data="{ open: false }">
    <x-site.image :src="$person->photoUrl()" :alt="$person->name" icon="user" :initials="$person->name" class="aspect-[4/5] w-full rounded-(--radius-card)" />
    <h3 class="mt-4 text-lg font-semibold text-ink">{{ $person->name }}</h3>
    <p class="text-sm font-medium text-gold-ink">{{ $person->designation }}</p>
    @if ($person->qualification || $person->experience)
        <p class="mt-1 text-sm text-muted">{{ collect([$person->qualification, $person->experience])->filter()->join(', ') }}</p>
    @endif
    @if ($person->bio)
        <div class="mt-2 text-sm leading-relaxed text-muted">
            <p :class="open ? '' : 'line-clamp-3'">{{ $person->bio }}</p>
            @if (mb_strlen($person->bio) > 160)
                <button type="button" @click="open = !open" :aria-expanded="open" class="mt-1 font-semibold text-link hover:underline"
                        x-text="open ? @js(__('Show less')) : @js(__('Read more'))">{{ __('Read more') }}</button>
            @endif
        </div>
    @endif
</li>
