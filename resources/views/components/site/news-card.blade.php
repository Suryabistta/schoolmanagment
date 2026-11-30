@props(['article'])
<article class="card-lift group relative flex flex-col overflow-hidden rounded-(--radius-card) border border-line bg-white">
    <div class="aspect-[16/10] overflow-hidden">
        <x-site.image :src="$article->imageUrl()" icon="newspaper" :seed="$article->title" class="size-full transition-transform duration-700 ease-out group-hover:scale-[1.04]" />
    </div>
    <div class="flex flex-1 flex-col p-5">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
            @if ($article->category)
                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-medium text-brand">{{ $article->category->name }}</span>
            @endif
            <x-site.date :date="$article->published_at" />
        </div>
        <h3 class="mt-3 text-lg leading-snug font-semibold text-ink">
            <a href="{{ route('news.show', $article) }}" class="after:absolute after:inset-0 group-hover:text-brand">{{ $article->title }}</a>
        </h3>
        @if ($article->excerpt)
            <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-muted">{{ $article->excerpt }}</p>
        @endif
    </div>
</article>
