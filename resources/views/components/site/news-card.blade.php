@props(['article'])
<article class="group flex flex-col overflow-hidden rounded-(--radius-card) border border-line bg-white">
    <a href="{{ route('news.show', $article) }}" class="block aspect-[16/10] overflow-hidden" tabindex="-1" aria-hidden="true">
        <x-site.image :src="$article->imageUrl()" icon="newspaper" class="size-full transition-transform duration-500 group-hover:scale-[1.03]" />
    </a>
    <div class="flex flex-1 flex-col p-5">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
            @if ($article->category)
                <span class="font-medium text-brand">{{ $article->category->name }}</span>
            @endif
            <x-site.date :date="$article->published_at" />
        </div>
        <h3 class="mt-2 text-lg leading-snug font-semibold text-ink">
            <a href="{{ route('news.show', $article) }}" class="hover:text-brand">{{ $article->title }}</a>
        </h3>
        @if ($article->excerpt)
            <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-muted">{{ $article->excerpt }}</p>
        @endif
    </div>
</article>
