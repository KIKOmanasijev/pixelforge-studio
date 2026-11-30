<?php

use App\ValueObjects\Money;

it('converts decimal dollar strings to nanodollars and back', function (string $decimal, int $nanodollars, string $formatted) {
    $money = Money::fromDecimal($decimal);

    expect($money->nanodollars)->toBe($nanodollars)
        ->and($money->toDecimal())->toBe($formatted);
})->with([
    ['12.50', 12_500_000_000, '12.500000000'],
    ['0.046125000', 46_125_000, '0.046125000'],
    ['0.000000001', 1, '0.000000001'],
    ['3', 3_000_000_000, '3.000000000'],
]);

it('adds a markup rounded half up to the nearest nanodollar', function (int $nanodollars, int $expected) {
    expect(Money::fromNanodollars($nanodollars)->withMarkup(25)->nanodollars)->toBe($expected);
})->with([
    [305_510_000, 381_887_500],
    [2, 3],
    [1, 1],
    [0, 0],
]);

it('formats amounts for people to read, keeping every significant decimal', function (int $nanodollars, string $formatted) {
    expect(Money::fromNanodollars($nanodollars)->format())->toBe($formatted);
})->with([
    [381_887_500, '$0.3818875'],
    [5_000_000_000, '$5.00'],
    [1_234_500_000_000, '$1,234.50'],
    [1, '$0.000000001'],
    [0, '$0.00'],
]);

it('rejects negative amounts', function () {
    Money::fromNanodollars(-1);
})->throws(InvalidArgumentException::class);

it('adds two amounts exactly', function () {
    expect(Money::fromDecimal('0.070700000')->plus(Money::fromDecimal('0.381887500'))->toDecimal())->toBe('0.452587500');
});
