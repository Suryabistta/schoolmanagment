@props(['site', 'inverse' => false])
<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'flex items-center gap-3 min-w-0']) }}>
    @if ($site['logo'])
        <img src="{{ \App\Services\MediaService::url($site['logo']) }}" alt="" class="h-11 w-auto shrink-0 sm:h-12" width="48" height="48">
    @else
        <span @class([
            'grid size-11 shrink-0 place-items-center rounded-full text-lg font-bold sm:size-12',
            'bg-brand text-white' => ! $inverse,
            'bg-white text-brand' => $inverse,
        ]) aria-hidden="true">{{ mb_substr($site['school_name'], 0, 1) }}</span>
    @endif
    <span class="min-w-0 leading-tight">
        <span @class(['block truncate text-[0.95rem] font-semibold tracking-tight sm:text-base', 'text-brand' => ! $inverse, 'text-white' => $inverse])>{{ $site['school_name'] }}</span>
        @if ($site['school_name_np'])
            <span lang="ne" @class(['block truncate text-xs', 'text-muted' => ! $inverse, 'text-white/70' => $inverse])>{{ $site['school_name_np'] }}</span>
        @elseif ($site['tagline'])
            <span @class(['block truncate text-xs', 'text-muted' => ! $inverse, 'text-white/70' => $inverse])>{{ $site['tagline'] }}</span>
        @endif
    </span>
</a>
