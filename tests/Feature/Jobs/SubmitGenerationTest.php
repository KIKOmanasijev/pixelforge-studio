<?php

use App\Enums\GenerationStatus;
use App\Jobs\SubmitGeneration;
use App\Models\Generation;
use App\Services\Pixelforge\PixelforgeException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;

function runSubmitGeneration(Generation $generation): SubmitGeneration
{
    $job = (new SubmitGeneration($generation))->withFakeQueueInteractions();

    app()->call([$job, 'handle']);

    return $job;
}

function pixelforgeError(int $status, string $code, ?int $retryAfter = null): void
{
    Http::fake(['pixelforge.promptedit.dev/v1/generations' => Http::response(
        ['error' => ['type' => 'api_error', 'code' => $code, 'message' => "Pixelforge said {$code}."]],
        $status,
        $retryAfter === null ? [] : ['Retry-After' => (string) $retryAfter],
    )]);
}

it('submits the generation with its uuid as the idempotency key and metadata', function () {
    $generation = Generation::factory()->create(['reference_images' => ['https://example.com/a.png']]);
    Http::fake(['pixelforge.promptedit.dev/v1/generations' => Http::response(pixelforgeGeneration($generation, [
        'status' => 'queued',
        'usage' => null,
        'image_url' => null,
        'started_at' => null,
        'completed_at' => null,
    ]), 202)]);

    runSubmitGeneration($generation)->assertNotReleased();

    Http::assertSent(fn (Request $request) => $request->hasHeader('Idempotency-Key', $generation->uuid)
        && $request->hasHeader('Authorization', 'Bearer pf_test_key')
        && $request->data() === [
            'prompt' => $generation->prompt,
            'size' => '1024x1024',
            'quality' => 'medium',
            'reference_images' => ['https://example.com/a.png'],
            'metadata' => ['generation_uuid' => $generation->uuid],
        ]);

    expect($generation->fresh())
        ->pixelforge_id->toBe('gen_01JC2Z8Q4N6V0M3H7X5T9R2B1K')
        ->status->toBe(GenerationStatus::Queued)
        ->rates->toBe(['input_text_tokens' => '5.000000000', 'input_image_tokens' => '10.000000000', 'output_tokens' => '40.000000000', 'reasoning_tokens' => '12.500000000']);
});

it('keeps the status a webhook already moved forward', function () {
    $generation = Generation::factory()->create(['status' => GenerationStatus::Processing]);
    Http::fake(['pixelforge.promptedit.dev/v1/generations' => Http::response(pixelforgeGeneration($generation, [
        'status' => 'queued',
        'usage' => null,
        'completed_at' => null,
    ]), 202, ['Idempotent-Replayed' => 'true'])]);

    runSubmitGeneration($generation);

    expect($generation->fresh()->status)->toBe(GenerationStatus::Processing);
});

it('retries after the delay Pixelforge asks for', function (int $status, string $code, int $retryAfter) {
    $generation = Generation::factory()->create();
    pixelforgeError($status, $code, $retryAfter);

    runSubmitGeneration($generation)->assertReleased(delay: $retryAfter);

    expect($generation->fresh()->status)->toBe(GenerationStatus::Queued);
})->with([
    'overloaded' => [503, 'overloaded', 2],
    'concurrency limit' => [429, 'concurrency_limit_exceeded', 5],
    'rate limit' => [429, 'rate_limit_exceeded', 30],
]);

it('retries when Pixelforge cannot be reached', function () {
    $generation = Generation::factory()->create();
    Http::fake(['pixelforge.promptedit.dev/v1/generations' => Http::failedConnection()]);

    runSubmitGeneration($generation)->assertReleased(delay: 2);
});

it('waits for a free slot instead of calling Pixelforge when three generations are in flight', function () {
    Generation::factory()->processing()->count(3)->create();
    $generation = Generation::factory()->create();

    runSubmitGeneration($generation)->assertReleased(delay: 5);

    Http::assertNothingSent();
});

it('fails the generation with a generic message and reports it when our request is at fault', function () {
    Exceptions::fake();
    $generation = Generation::factory()->create();
    pixelforgeError(401, 'invalid_api_key');

    runSubmitGeneration($generation)->assertNotReleased();

    expect($generation->fresh())
        ->status->toBe(GenerationStatus::Failed)
        ->error_message->toBe('Something went wrong on our side. You were not charged; please try again.');

    Exceptions::assertReported(PixelforgeException::class);
});

it('fails the generation at no cost when Pixelforge rejects it', function (int $status, string $code) {
    $generation = Generation::factory()->create();
    pixelforgeError($status, $code);

    runSubmitGeneration($generation)->assertNotReleased();

    expect($generation->fresh())
        ->status->toBe(GenerationStatus::Failed)
        ->error_code->toBe($code)
        ->error_message->toBe("Pixelforge said {$code}.")
        ->and($generation->fresh()->charge->nanodollars)->toBe(0);
})->with([
    'content policy' => [400, 'content_policy_violation'],
    'daily limit' => [429, 'daily_limit_exceeded'],
]);

it('leaves a generation Pixelforge accepted to Pixelforge when retries run out', function () {
    $generation = Generation::factory()->submitted()->create();

    (new SubmitGeneration($generation))->failed(null);

    expect($generation->fresh()->status)->toBe(GenerationStatus::Queued);
});

it('fails the generation at no cost when retries run out', function () {
    $generation = Generation::factory()->create();

    (new SubmitGeneration($generation))->failed(null);

    expect($generation->fresh())
        ->status->toBe(GenerationStatus::Failed)
        ->error_code->toBe('submission_failed')
        ->and($generation->fresh()->charge->nanodollars)->toBe(0);
});
