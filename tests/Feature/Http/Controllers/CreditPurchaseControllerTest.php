<?php

use App\Models\CreditPurchase;
use App\Models\User;

it('redirects guests to the login page', function () {
    $this->post(route('credit-purchases.store'), ['pack' => 10])->assertRedirect(route('login'));

    expect(CreditPurchase::count())->toBe(0);
});

it('adds the chosen pack to the user\'s credits', function (int $pack, string $amount, string $toast) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('generations.index'))
        ->post(route('credit-purchases.store'), ['pack' => $pack])
        ->assertRedirect(route('generations.index'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => $toast]);

    $purchase = CreditPurchase::sole();

    expect($purchase->user_id)->toBe($user->id)
        ->and($purchase->amount->toDecimal())->toBe($amount);
})->with([
    [5, '5.000000000', 'Added $5.00 in credits.'],
    [10, '10.000000000', 'Added $10.00 in credits.'],
    [25, '25.000000000', 'Added $25.00 in credits.'],
]);

it('rejects a pack that is not offered', function (mixed $pack) {
    $this->actingAs(User::factory()->create())
        ->post(route('credit-purchases.store'), ['pack' => $pack])
        ->assertSessionHasErrors('pack');

    expect(CreditPurchase::count())->toBe(0);
})->with([
    'missing' => [null],
    'an amount that is not a pack' => [1000],
    'a fraction of a pack' => ['5.5'],
    'not a number' => ['ten'],
]);
