<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Runs on every deploy, so every seeder must be idempotent.
     */
    public function run(): void
    {
        $this->call(DemoUserSeeder::class);
    }
}
