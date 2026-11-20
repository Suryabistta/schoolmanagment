{{-- Breadcrumb items after "Dashboard" (used inside @section('breadcrumbs')). $items = [['label' => .., 'url' => ?..], ...] --}}
@props(['items' => []])
@foreach ($items as $item)
    <li aria-hidden="true">/</li>
    @if (! empty($item['url']) && ! $loop->last)
        <li><a href="{{ $item['url'] }}" class="hover:text-ink">{{ $item['label'] }}</a></li>
    @else
        <li class="truncate text-ink" aria-current="page">{{ $item['label'] }}</li>
    @endif
@endforeach
