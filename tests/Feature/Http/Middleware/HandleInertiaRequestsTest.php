<?php

use App\Models\CreditPurchase;
use App\Models\Generation;
use App\Models\User;
use App\ValueObjects\Money;
use Inertia\Testing\AssertableInertia as Assert;

it('shares the user\'s available and held credits and the packs they can buy', function () {
    $user = User::factory()
        ->has(CreditPurchase::factory())
        ->has(Generation::factory()->processing()->state(['estimated_charge' => Money::fromDecimal('0.3')]))
        ->has(Generation::factory()->succeeded())
        ->create();

    $this->actingAs($user)
        ->get(route('generations.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('credits.balance', '9.629300000')
            ->where('credits.held', '0.300000000')
            ->where('credits.packs', [
                ['value' => 5, 'amount' => '5.000000000'],
                ['value' => 10, 'amount' => '10.000000000'],
                ['value' => 25, 'amount' => '25.000000000'],
            ]));
});

it('shares no credits with guests', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('credits', null));
});

it('shares whether the user can see the admin report', function (bool $isAdmin) {
    $user = $isAdmin ? User::factory()->admin()->create() : User::factory()->create();

    $this->actingAs($user)
        ->get(route('generations.index'))
        ->assertInertia(fn (Assert $page) => $page->where('can.viewAdminReport', $isAdmin));
})->with([
    'an admin' => [true],
    'a user who is not an admin' => [false],
]);
