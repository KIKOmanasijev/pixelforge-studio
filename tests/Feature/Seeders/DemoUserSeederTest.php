<?php

use App\Actions\GetCreditBalance;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Support\Facades\Hash;

it('creates a verified regular user and a verified admin with ten dollars each', function () {
    $this->seed(DemoUserSeeder::class);

    $regular = User::query()->where('email', 'regular@example.test')->sole();
    $admin = User::query()->where('email', 'admin@example.test')->sole();

    expect($regular->is_admin)->toBeFalse()
        ->and($admin->is_admin)->toBeTrue()
        ->and($regular->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $admin->password))->toBeTrue()
        ->and(app(GetCreditBalance::class)->handle($regular)->available->toDecimal())->toBe('10.000000000');
});

it('can run on every deploy without duplicating users or credits', function () {
    $this->seed(DemoUserSeeder::class);
    $this->seed(DemoUserSeeder::class);

    expect(User::count())->toBe(2)
        ->and(User::query()->where('email', 'regular@example.test')->sole()->creditPurchases()->count())->toBe(1);
});
