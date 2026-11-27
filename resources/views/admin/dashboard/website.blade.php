{{-- Website numbers, new inquiries, shortcuts and drafts: only for users who edit the website (manage-content). --}}
<section aria-labelledby="dash-website" class="mt-2">
    <h2 id="dash-website" class="text-sm font-semibold text-muted">{{ __('Website') }}</h2>

    @php $cols = [2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4', 5 => 'lg:grid-cols-5'][max(2, min($cards->count(), 5))]; @endphp
    <dl class="mt-3 grid grid-cols-2 gap-4 {{ $cols }}">
        @foreach ($cards as $card)
            <div class="panel p-4">
                <dt class="text-sm text-muted">{{ $card['label'] }}</dt>
                <dd class="mt-1 text-3xl font-semibold text-ink tabular-nums">
                    @if ($card['url'])<a href="{{ $card['url'] }}" class="hover:text-brand">{{ $card['count'] }}</a>@else{{ $card['count'] }}@endif
                </dd>
            </div>
        @endforeach
    </dl>

    @if ($inquiries->isNotEmpty())
        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            @foreach ($inquiries as $box)
                <section class="panel p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-semibold text-ink">{{ $box['label'] }}</h3>
                        <a href="{{ $box['url'] }}" @class(['rounded-full px-2.5 py-0.5 text-sm font-semibold tabular-nums', 'bg-blue-50 text-blue-800' => $box['count'], 'bg-surface text-muted' => ! $box['count']])>{{ $box['count'] }}</a>
                    </div>
                    @if ($box['recent']->isEmpty())
                        <p class="mt-3 text-sm text-muted">{{ __('Nothing received yet.') }}</p>
                    @else
                        <ul class="mt-3 divide-y divide-line text-sm">
                            @foreach ($box['recent'] as $item)
                                <li class="flex items-center justify-between gap-3 py-2">
                                    <a href="{{ route(str_replace('.index', '.show', $box['route']), $item) }}" class="min-w-0 truncate text-ink hover:text-brand">
                                        <span class="font-mono text-xs text-muted">{{ $item->reference }}</span> {{ $item->guardian_name ?? $item->name }}
                                    </a>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-xs {{ $item->status->badgeClasses() }}">{{ $item->status->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>
    @endif

    @if ($quick->isNotEmpty())
        <h3 class="mt-8 text-sm font-semibold text-muted">{{ __('Quick actions') }}</h3>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($quick as [$label, $route, $module, $icon])
                <a href="{{ route($route) }}" class="panel flex items-center gap-3 p-4 font-medium text-ink hover:border-brand/30">
                    <span class="grid size-9 place-items-center rounded-full bg-brand-50 text-brand"><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" aria-hidden="true" /></span>
                    {{ __($label) }}
                </a>
            @endforeach
        </div>
    @endif

    @if ($drafts->isNotEmpty())
        <section class="panel mt-8 p-5">
            <h3 class="font-semibold text-ink">{{ __('Unfinished drafts') }}</h3>
            <ul class="mt-3 divide-y divide-line">
                @foreach ($drafts as $draft)
                    <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                        <a href="{{ route('admin.news.edit', $draft) }}" class="font-medium text-ink hover:text-brand">{{ $draft->title }}</a>
                        <span class="shrink-0 text-xs text-muted">{{ $draft->updated_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</section>
