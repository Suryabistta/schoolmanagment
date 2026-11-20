<?php

use App\Models\Statistic;
use App\Services\ContentService;

it('moves items up and down in sort order', function () {
    $a = Statistic::create(['label' => 'A', 'value' => '1', 'sort_order' => 5]);
    $b = Statistic::create(['label' => 'B', 'value' => '2', 'sort_order' => 5]);
    $c = Statistic::create(['label' => 'C', 'value' => '3', 'sort_order' => 9]);
    $service = app(ContentService::class);

    $service->move($c, 'up');
    expect(Statistic::orderBy('sort_order')->pluck('label')->all())->toBe(['A', 'C', 'B']);

    $service->move($a, 'up'); // already first: no change
    $service->move($a, 'down');
    expect(Statistic::orderBy('sort_order')->pluck('label')->all())->toBe(['C', 'A', 'B']);
});
