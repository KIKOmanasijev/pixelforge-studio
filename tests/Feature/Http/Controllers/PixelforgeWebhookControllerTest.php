<?php

use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Models\PixelforgeWebhookEvent;

it('returns 403 when the signature is invalid', function (?string $secret, int $secondsAgo) {
    $generation = Generation::factory()->processing()->create();

    postPixelforgeWebhook(
        pixelforgeEvent('generation.succeeded', pixelforgeGeneration($generation)),
        secret: $secret,
        timestamp: now()->getTimestamp() - $secondsAgo,
    )->assertForbidden();

    expect($generation->fresh()->status)->toBe(GenerationStatus::Processing)
        ->and(PixelforgeWebhookEvent::count())->toBe(0);
})->with([
    'signed with another secret' => ['whsec_someone_else', 0],
    'signed too long ago' => [null, 301],
]);

it('records the exact cost and charge when a generation succeeds', function () {
    $generation = Generation::factory()->processing()->create();

    postPixelforgeWebhook(pixelforgeEvent('generation.succeeded', pixelforgeGeneration($generation)))->assertNoContent();

    $generation->refresh();

    expect($generation->status)->toBe(GenerationStatus::Succeeded)
        ->and($generation->provider_cost->toDecimal())->toBe('0.305510000')
        ->and($generation->charge->toDecimal())->toBe('0.381887500')
        ->and($generation->usage['reasoning_tokens'])->toBe(3184)
        ->and($generation->image_url)->toStartWith('https://pixelforge.promptedit.dev/images/')
        ->and($generation->completed_at?->toIso8601ZuluString())->toBe('2026-11-04T14:03:29Z');
});

it('records a failed generation at no cost', function () {
    $generation = Generation::factory()->processing()->create();

    postPixelforgeWebhook(pixelforgeEvent('generation.failed', pixelforgeGeneration($generation, [
        'status' => 'failed',
        'usage' => null,
        'image_url' => null,
        'error' => ['code' => 'generation_failed', 'message' => 'The model could not produce an image for this prompt.'],
    ])))->assertNoContent();

    $generation->refresh();

    expect($generation->status)->toBe(GenerationStatus::Failed)
        ->and($generation->charge->nanodollars)->toBe(0)
        ->and($generation->provider_cost->nanodollars)->toBe(0)
        ->and($generation->error_code)->toBe('generation_failed');
});

it('handles an event delivered twice only once', function () {
    $generation = Generation::factory()->processing()->create();
    $event = pixelforgeEvent('generation.succeeded', pixelforgeGeneration($generation));

    postPixelforgeWebhook($event)->assertNoContent();
    postPixelforgeWebhook($event)->assertNoContent();

    expect(PixelforgeWebhookEvent::count())->toBe(1)
        ->and($generation->fresh()->charge->toDecimal())->toBe('0.381887500');
});

it('never moves a finished generation back when events arrive out of order', function () {
    $generation = Generation::factory()->processing()->create();

    postPixelforgeWebhook(pixelforgeEvent('generation.succeeded', pixelforgeGeneration($generation)));
    postPixelforgeWebhook(pixelforgeEvent('generation.processing', pixelforgeGeneration($generation, [
        'status' => 'processing',
        'usage' => null,
        'image_url' => null,
        'completed_at' => null,
    ])))->assertNoContent();

    $generation->refresh();

    expect($generation->status)->toBe(GenerationStatus::Succeeded)
        ->and($generation->charge->toDecimal())->toBe('0.381887500')
        ->and(PixelforgeWebhookEvent::count())->toBe(2);
});

it('matches a webhook that arrives before the create request returned', function () {
    $generation = Generation::factory()->create();

    postPixelforgeWebhook(pixelforgeEvent('generation.processing', pixelforgeGeneration($generation, [
        'status' => 'processing',
        'usage' => null,
        'image_url' => null,
        'completed_at' => null,
    ])))->assertNoContent();

    expect($generation->fresh())
        ->status->toBe(GenerationStatus::Processing)
        ->pixelforge_id->toBe('gen_01JC2Z8Q4N6V0M3H7X5T9R2B1K');
});

it('acknowledges events it has nothing to apply to', function (array $event) {
    postPixelforgeWebhook($event)->assertNoContent();

    expect(PixelforgeWebhookEvent::sole()->generation_id)->toBeNull();
})->with([
    'a ping' => [['id' => 'evt_PING', 'object' => 'event', 'type' => 'ping', 'created_at' => '2026-11-04T14:03:29Z', 'data' => []]],
    'a ping with an object' => [['id' => 'evt_PING', 'object' => 'event', 'type' => 'ping', 'created_at' => '2026-11-04T14:03:29Z', 'data' => ['object' => ['message' => 'Test event']]]],
    'an unknown generation' => fn () => pixelforgeEvent('generation.succeeded', [...pixelforgeFixture('generation'), 'id' => 'gen_UNKNOWN']),
]);

it('records a generation that fails while still queued at no cost', function () {
    $generation = Generation::factory()->submitted()->create();

    postPixelforgeWebhook(pixelforgeEvent('generation.failed', pixelforgeGeneration($generation, [
        'status' => 'failed',
        'usage' => null,
        'image_url' => null,
        'error' => ['code' => 'internal_error', 'message' => 'Something went wrong on our side.'],
    ])))->assertNoContent();

    expect($generation->fresh())
        ->status->toBe(GenerationStatus::Failed)
        ->error_code->toBe('internal_error')
        ->and($generation->fresh()->charge->nanodollars)->toBe(0);
});

it('applies the outcome of a generation we gave up submitting that Pixelforge did accept', function () {
    $generation = Generation::factory()->create([
        'status' => GenerationStatus::Failed,
        'error_code' => Generation::SUBMISSION_FAILED,
        'error_message' => 'Pixelforge was unavailable for too long.',
    ]);

    postPixelforgeWebhook(pixelforgeEvent('generation.succeeded', pixelforgeGeneration($generation)))->assertNoContent();

    expect($generation->fresh())
        ->status->toBe(GenerationStatus::Succeeded)
        ->error_code->toBeNull()
        ->and($generation->fresh()->charge->toDecimal())->toBe('0.381887500');
});

it('returns 422 JSON for a malformed event so Pixelforge retries it', function () {
    postPixelforgeWebhook(['id' => 'evt_BROKEN', 'type' => 'generation.succeeded'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('data.object');

    expect(PixelforgeWebhookEvent::count())->toBe(0);
});

it('does not record a succeeded event that has no usage, so it is retried instead of charged as free', function () {
    $generation = Generation::factory()->processing()->create();

    postPixelforgeWebhook(pixelforgeEvent('generation.succeeded', pixelforgeGeneration($generation, ['usage' => null])))
        ->assertServerError();

    expect($generation->fresh()->status)->toBe(GenerationStatus::Processing)
        ->and(PixelforgeWebhookEvent::count())->toBe(0);
});
