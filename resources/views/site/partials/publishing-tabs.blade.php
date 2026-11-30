{{-- Tabs linking News / Notices / Events; only enabled modules are shown. Sits on the dark page-header band. --}}
@php $tabs = array_filter(['news' => ['News', 'news.index'], 'notices' => ['Notices', 'notices.index'], 'events' => ['Events', 'events.index']], fn ($m) => module_enabled($m), ARRAY_FILTER_USE_KEY); @endphp
@if (count($tabs) > 1)
    <div class="mt-8 inline-flex gap-1 rounded-full bg-white/10 p-1 text-sm font-semibold ring-1 ring-white/15 ring-inset">
        @foreach ($tabs as $module => [$label, $route])
            @if ($module === $current)
                <span class="inline-flex min-h-10 items-center rounded-full bg-white px-4 text-brand" aria-current="page">{{ __($label) }}</span>
            @else
                <a href="{{ route($route) }}" class="inline-flex min-h-10 items-center rounded-full px-4 text-white/85 transition-colors hover:bg-white/10 hover:text-white">{{ __($label) }}</a>
            @endif
        @endforeach
    </div>
@endif
