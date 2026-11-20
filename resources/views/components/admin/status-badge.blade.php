{{-- Publication state, including "Scheduled" for future published_at and "Expired" for notices. --}}
@props(['model'])
@php
    $status = $model->status instanceof \BackedEnum ? $model->status->value : $model->status;
    [$label, $classes] = match (true) {
        $status !== 'published' => ['Draft', 'bg-slate-100 text-slate-700'],
        isset($model->published_at) && $model->published_at?->isFuture() => ['Scheduled', 'bg-blue-50 text-blue-800'],
        method_exists($model, 'isExpired') && $model->isExpired() => ['Expired', 'bg-amber-50 text-amber-800'],
        default => ['Published', 'bg-emerald-50 text-emerald-800'],
    };
@endphp
<span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $classes }}">{{ $label }}</span>
