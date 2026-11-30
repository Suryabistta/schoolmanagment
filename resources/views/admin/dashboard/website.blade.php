{{--
    The website at a glance, for those who edit it (manage-content). $compact: one small card of counts (school
    admins, whose dashboard is about the school); otherwise counts as tiles, the newest inquiries and drafts
    (content editors, whose dashboard it is).
--}}
@if ($compact ?? false)
    <section class="card flex h-full flex-col" aria-labelledby="dash-website">
        <div class="card-header">
            <h2 id="dash-website" class="card-title">{{ __('Website') }}</h2>
            <a href="{{ route('home') }}" target="_blank" class="card-link">{{ __('View website') }} <x-heroicon-m-arrow-top-right-on-square class="size-3.5" aria-hidden="true" /></a>
        </div>
        <dl class="grid flex-1 grid-cols-2 gap-px overflow-hidden rounded-b-(--radius-card) bg-line-soft">
            @foreach ($website['cards']->take(4) as $card)
                <div class="flex flex-col-reverse justify-center bg-white px-5 py-3.5">
                    <dt class="text-xs text-muted">{{ $card['label'] }}</dt>
                    <dd class="text-lg font-semibold text-ink tabular-nums">
                        @if ($card['url'])<a href="{{ $card['url'] }}" class="hover:text-brand">{{ $card['count'] }}</a>@else{{ $card['count'] }}@endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>
@else
    <section aria-labelledby="dash-website" class="space-y-6">
        <h2 id="dash-website" class="sr-only">{{ __('Website') }}</h2>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
            @foreach ($website['cards'] as $card)
                <x-admin.kpi :label="$card['label']" :value="$card['count']" :href="$card['url']" :icon="$card['icon']" />
            @endforeach
        </div>

        @if ($website['inquiries']->isNotEmpty())
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                @foreach ($website['inquiries'] as $box)
                    <section class="card">
                        <div class="card-header">
                            <h3 class="card-title">{{ $box['label'] }}</h3>
                            <a href="{{ $box['url'] }}" @class(['badge tabular-nums', 'badge-info' => $box['count'], 'badge-neutral' => ! $box['count']])>{{ $box['count'] }}</a>
                        </div>
                        @if ($box['recent']->isEmpty())
                            <p class="px-5 py-8 text-center text-sm text-muted">{{ __('Nothing received yet.') }}</p>
                        @else
                            <ul class="divide-y divide-line-soft">
                                @foreach ($box['recent'] as $item)
                                    <li>
                                        <a href="{{ route(str_replace('.index', '.show', $box['route']), $item) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm transition-colors duration-150 hover:bg-slate-50/80">
                                            <span class="min-w-0 truncate">
                                                <span class="font-medium text-ink">{{ $item->guardian_name ?? $item->name }}</span>
                                                <span class="ml-1 text-xs text-muted tabular-nums">{{ $item->reference }}</span>
                                            </span>
                                            <span class="badge shrink-0 {{ $item->status->badgeClasses() }}">{{ $item->status->label() }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif

        @if ($website['drafts']->isNotEmpty())
            <section class="card">
                <div class="card-header"><h3 class="card-title">{{ __('Unfinished drafts') }}</h3></div>
                <ul class="divide-y divide-line-soft">
                    @foreach ($website['drafts'] as $draft)
                        <li>
                            <a href="{{ route('admin.news.edit', $draft) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm transition-colors duration-150 hover:bg-slate-50/80">
                                <span class="min-w-0 truncate font-medium text-ink">{{ $draft->title }}</span>
                                <span class="shrink-0 text-xs text-muted">{{ $draft->updated_at->diffForHumans() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </section>
@endif
