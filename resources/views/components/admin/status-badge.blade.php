{{-- Publication state, including "Scheduled" for future published_at and "Expired" for notices. --}}
@props(['model'])
@php
    $status = $model->status instanceof \BackedEnum ? $model->status->value : $model->status;
    [$label, $classes] = match (true) {
        $status !== 'published' => [__('Draft'), 'badge-neutral'],
        isset($model->published_at) && $model->published_at?->isFuture() => [__('Scheduled'), 'badge-info'],
        method_exists($model, 'isExpired') && $model->isExpired() => [__('Expired'), 'badge-warning'],
        default => [__('Published'), 'badge-success'],
    };
@endphp
<span class="badge {{ $classes }}">{{ $label }}</span>
