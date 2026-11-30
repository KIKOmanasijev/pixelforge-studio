<?php

use App\Models\User;

it('makes the user with the email an admin', function () {
    $user = User::factory()->create(['email' => 'ada@example.com']);

    $this->artisan('app:make-admin', ['email' => 'ada@example.com'])
        ->expectsOutput('ada@example.com is now an admin.')
        ->assertSuccessful();

    expect($user->fresh()->is_admin)->toBeTrue();
});

it('fails when no user has the email', function () {
    $user = User::factory()->create(['email' => 'ada@example.com']);

    $this->artisan('app:make-admin', ['email' => 'grace@example.com'])
        ->expectsOutput('There is no user with the email grace@example.com.')
        ->assertFailed();

    expect($user->fresh()->is_admin)->toBeFalse();
});
