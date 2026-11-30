<?php

use App\ValueObjects\Balance;
use App\ValueObjects\Money;

it('is what was purchased minus what was spent, and can go below zero', function (string $purchased, string $spent, string $balance) {
    expect(Balance::of(Money::fromDecimal($purchased), Money::fromDecimal($spent))->toDecimal())->toBe($balance);
})->with([
    ['10', '0.381887500', '9.618112500'],
    ['10', '10', '0.000000000'],
    ['0.1', '0.112', '-0.012000000'],
]);

it('covers amounts up to the balance and reports how much more is needed beyond it', function (int $balance, int $amount, bool $covers, int $shortfall) {
    $balance = new Balance($balance);

    expect($balance->covers(Money::fromNanodollars($amount)))->toBe($covers)
        ->and($balance->shortfallFor(Money::fromNanodollars($amount))->nanodollars)->toBe($shortfall);
})->with([
    'more than enough' => [100, 40, true, 0],
    'exactly enough' => [100, 100, true, 0],
    'one nanodollar short' => [100, 101, false, 1],
    'in debt' => [-50, 100, false, 150],
]);
