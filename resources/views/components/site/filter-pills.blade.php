{{-- Category filter links. $options = [['label' => .., 'url' => .., 'active' => bool], ...] --}}
@props(['options', 'label' => 'Filter'])
<nav aria-label="{{ __($label) }}" class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
    <ul class="flex gap-2 pb-1 sm:flex-wrap">
        @foreach ($options as $option)
            <li class="shrink-0">
                <a href="{{ $option['url'] }}" @if ($option['active']) aria-current="true" @endif
                   @class([
                       'inline-flex min-h-9 items-center rounded-full border px-4 text-sm font-medium transition-colors',
                       'border-brand bg-brand text-white' => $option['active'],
                       'border-line bg-white text-ink hover:border-brand/40' => ! $option['active'],
                   ])>{{ $option['label'] }}</a>
            </li>
        @endforeach
    </ul>
</nav>
