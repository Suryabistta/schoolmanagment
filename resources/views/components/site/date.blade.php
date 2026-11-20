@props(['date', 'mode' => null, 'time' => false])
@if ($date)
    <time datetime="{{ $date->toIso8601String() }}" {{ $attributes }}>{{ \App\Support\NepaliDate::format($date, $mode, $time) }}</time>
@endif
