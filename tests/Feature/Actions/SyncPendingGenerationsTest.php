<?php

use App\Actions\SyncPendingGenerations;
use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Services\Pixelforge\PixelforgeException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;

it('polls Pixelforge for generations that went quiet', function () {
    $generation = Generation::factory()->processing()->create(['updated_at' => now()->subMinutes(5)]);
    Http::fake(["pixelforge.promptedit.dev/v1/generations/{$generation->pixelforge_id}" => Http::response(pixelforgeGeneration($generation))]);

    $checked = app(SyncPendingGenerations::class)->handle();

    expect($checked)->toBe(1)
        ->and($generation->fresh()->status)->toBe(GenerationStatus::Succeeded)
        ->and($generation->fresh()->charge->toDecimal())->toBe('0.381887500');
});

it('leaves recently updated and finished generations alone', function () {
    Generation::factory()->processing()->create(['updated_at' => now()->subMinute()]);
    Generation::factory()->succeeded()->create(['updated_at' => now()->subHour()]);

    expect(app(SyncPendingGenerations::class)->handle())->toBe(0);

    Http::assertNothingSent();
});

it('marks a generation as checked even when Pixelforge cannot answer, so the next run moves on', function () {
    Exceptions::fake();
    $this->freezeSecond();
    $generation = Generation::factory()->processing()->create(['updated_at' => now()->subMinutes(5)]);
    Http::fake(["pixelforge.promptedit.dev/v1/generations/{$generation->pixelforge_id}" => Http::response(status: 503)]);

    app(SyncPendingGenerations::class)->handle();

    expect($generation->fresh()->updated_at->equalTo(now()))->toBeTrue();
    Exceptions::assertReported(PixelforgeException::class);
});
