<?php

use App\Services\Payroll\IncomeTax;

it('taxes annual income slab by slab with the configured FY 2083/84 table', function (int $taxableRupees, int $expectedTaxRupees) {
    expect(IncomeTax::fromConfig()->annual($taxableRupees * 100, 'single', ssfContributor: false))->toBe($expectedTaxRupees * 100);
})->with([
    'no income' => [0, 0],
    'inside the 1% slab' => [500000, 5000],
    'top of the 1% slab' => [1000000, 10000],
    'into the 10% slab' => [1200000, 30000],
    'into the 20% slab' => [2000000, 160000],
    'into the 29% slab' => [4500000, 810000], // the Finance Act 2083 example: 6,65,000 + 29% of 5,00,000
]);

it('does not charge the 1% social security tax slab to SSF contributors', function () {
    $tax = IncomeTax::fromConfig();

    expect($tax->annual(80000000, 'single', ssfContributor: true))->toBe(0)
        ->and($tax->annual(120000000, 'single', ssfContributor: true))->toBe(2000000);
});

it('uses the couple table for couple assessment', function () {
    $tax = new IncomeTax([
        'single' => [['upto' => 500000, 'rate' => 1, 'social_security' => true], ['upto' => null, 'rate' => 10]],
        'couple' => [['upto' => 600000, 'rate' => 1, 'social_security' => true], ['upto' => null, 'rate' => 10]],
    ]);

    expect($tax->annual(70000000, 'single', ssfContributor: false))->toBe(2500000)
        ->and($tax->annual(70000000, 'couple', ssfContributor: false))->toBe(1600000);
});
