<?php

use App\Actions\GetCreditBalance;
use App\Models\CreditPurchase;
use App\Models\Generation;
use App\Models\User;
use App\ValueObjects\Money;

it('starts new users at zero', function () {
    expect(app(GetCreditBalance::class)->handle(User::factory()->create())->toDecimal())->toBe('0.000000000');
});

it('adds purchases, holds the estimate of unfinished generations and counts the charge of finished ones', function () {
    $user = User::factory()->create();
    CreditPurchase::factory()->for($user)->createMany([
        ['amount' => Money::fromDecimal('10')],
        ['amount' => Money::fromDecimal('5')],
    ]);
    Generation::factory()->for($user)->create(['estimated_charge' => Money::fromDecimal('0.2')]);
    Generation::factory()->processing()->for($user)->create(['estimated_charge' => Money::fromDecimal('0.3')]);
    Generation::factory()->succeeded()->for($user)->create(['estimated_charge' => Money::fromDecimal('0.5'), 'charge' => Money::fromDecimal('0.07')]);
    Generation::factory()->failed()->for($user)->create(['estimated_charge' => Money::fromDecimal('0.5')]);
    CreditPurchase::factory()->create();
    Generation::factory()->succeeded()->create();

    expect(app(GetCreditBalance::class)->handle($user)->toDecimal())->toBe('14.430000000');
});

it('frees the difference when a generation costs less than its estimate', function () {
    $user = User::factory()->has(CreditPurchase::factory())->create();
    $generation = Generation::factory()->processing()->for($user)->create(['estimated_charge' => Money::fromDecimal('0.5')]);

    expect(app(GetCreditBalance::class)->handle($user)->toDecimal())->toBe('9.500000000');

    postPixelforgeWebhook(pixelforgeEvent('generation.succeeded', pixelforgeGeneration($generation)))->assertNoContent();

    expect($generation->fresh()->charge->toDecimal())->toBe('0.381887500')
        ->and(app(GetCreditBalance::class)->handle($user)->toDecimal())->toBe('9.618112500');
});
