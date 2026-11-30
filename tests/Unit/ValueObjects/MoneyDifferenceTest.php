<?php

use App\ValueObjects\Money;
use App\ValueObjects\MoneyDifference;

it('subtracts the second amount from the first, keeping the sign', function (string $amount, string $subtracted, string $expected) {
    expect(MoneyDifference::between(Money::fromDecimal($amount), Money::fromDecimal($subtracted))->toDecimal())->toBe($expected);
})->with([
    'a profit' => ['0.381887500', '0.305510000', '0.076377500'],
    'a loss' => ['0.305510000', '0.381887500', '-0.076377500'],
    'a loss of one nanodollar' => ['0.000000000', '0.000000001', '-0.000000001'],
    'a loss over a dollar' => ['1.000000000', '12.500000000', '-11.500000000'],
    'no difference' => ['0.056560000', '0.056560000', '0.000000000'],
]);
