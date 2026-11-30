<?php

use App\ValueObjects\Money;

it('subtracts one amount from another, keeping the sign', function (string $amount, string $subtracted, string $decimal, string $formatted) {
    $difference = Money::fromDecimal($amount)->minus(Money::fromDecimal($subtracted));

    expect($difference->toDecimal())->toBe($decimal)
        ->and($difference->format())->toBe($formatted);
})->with([
    'a positive balance' => ['10', '0.381887500', '9.618112500', '$9.6181125'],
    'nothing left' => ['10', '10', '0.000000000', '$0.00'],
    'a debt' => ['0.1', '0.112', '-0.012000000', '-$0.012'],
    'a loss of one nanodollar' => ['0', '0.000000001', '-0.000000001', '-$0.000000001'],
    'a loss over a thousand dollars' => ['1', '1250.5', '-1249.500000000', '-$1,249.50'],
]);

it('knows whether it is zero or negative', function (string $amount, string $subtracted, bool $isZero, bool $isNegative) {
    $difference = Money::fromDecimal($amount)->minus(Money::fromDecimal($subtracted));

    expect($difference->isZero())->toBe($isZero)
        ->and($difference->isNegative())->toBe($isNegative);
})->with([
    'positive' => ['2', '1', false, false],
    'zero' => ['1', '1', true, false],
    'negative' => ['1', '2', false, true],
]);

it('covers amounts up to itself and reports how much more is needed beyond it', function (int $purchased, int $spent, int $amount, bool $covers, int $shortfall) {
    $balance = Money::fromNanodollars($purchased)->minus(Money::fromNanodollars($spent));

    expect($balance->covers(Money::fromNanodollars($amount)))->toBe($covers)
        ->and($balance->shortfallFor(Money::fromNanodollars($amount))->nanodollars)->toBe($shortfall);
})->with([
    'more than enough' => [100, 0, 40, true, 0],
    'exactly enough' => [100, 0, 100, true, 0],
    'one nanodollar short' => [100, 0, 101, false, 1],
    'in debt' => [100, 150, 100, false, 150],
]);
