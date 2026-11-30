<?php

namespace Database\Seeders;

use App\Enums\CreditPack;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo accounts for reviewers. Safe to run on every deploy: it updates the accounts
 * in place and only gives starting credits once. It uses no factories, because
 * production installs skip the dev dependencies they need.
 */
class DemoUserSeeder extends Seeder
{
    private const string PASSWORD = 'password';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedUser('Regular User', 'regular@example.test', isAdmin: false);
        $this->seedUser('Admin User', 'admin@example.test', isAdmin: true);
    }

    private function seedUser(string $name, string $email, bool $isAdmin): void
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => $name,
            'password' => self::PASSWORD,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'is_admin' => $isAdmin,
        ])->save();

        if ($user->creditPurchases()->doesntExist()) {
            $user->creditPurchases()->create(['amount' => CreditPack::Ten->amount()]);
        }
    }
}
