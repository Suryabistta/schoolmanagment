{{-- Tabs linking News / Notices / Events; only enabled modules are shown. --}}
@php $tabs = array_filter(['news' => ['News', 'news.index'], 'notices' => ['Notices', 'notices.index'], 'events' => ['Events', 'events.index']], fn ($m) => module_enabled($m), ARRAY_FILTER_USE_KEY); @endphp
@if (count($tabs) > 1)
    <div class="mt-6 flex gap-5 text-sm font-semibold">
        @foreach ($tabs as $module => [$label, $route])
            @if ($module === $current)
                <span class="border-b-2 border-gold pb-1 text-brand" aria-current="page">{{ __($label) }}</span>
            @else
                <a href="{{ route($route) }}" class="pb-1 text-muted hover:text-brand">{{ __($label) }}</a>
            @endif
        @endforeach
    </div>
@endif
