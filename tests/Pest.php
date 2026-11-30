<?php

use App\Models\Generation;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->beforeEach(fn () => Http::preventStrayRequests())
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Pixelforge helpers
|--------------------------------------------------------------------------
*/

/**
 * @return array<string, mixed>
 */
function pixelforgeFixture(string $name): array
{
    return json_decode((string) file_get_contents(__DIR__."/Fixtures/Pixelforge/{$name}.json"), true);
}

function fakePixelforgePricing(): void
{
    Http::fake(['pixelforge.promptedit.dev/v1/pricing' => Http::response(pixelforgeFixture('pricing'))]);
}

/**
 * A Pixelforge generation object for one of our generations. It succeeded with
 * 12 text, 765 image, 6,450 output and 3,184 reasoning tokens: $0.305510000.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function pixelforgeGeneration(Generation $generation, array $overrides = []): array
{
    return [
        ...pixelforgeFixture('generation'),
        'id' => $generation->pixelforge_id ?? 'gen_01JC2Z8Q4N6V0M3H7X5T9R2B1K',
        'metadata' => ['generation_uuid' => $generation->uuid],
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $generation
 * @return array<string, mixed>
 */
function pixelforgeEvent(string $type, array $generation, ?string $id = null): array
{
    return [
        'id' => $id ?? 'evt_'.Str::upper(Str::random(26)),
        'object' => 'event',
        'type' => $type,
        'created_at' => now()->toIso8601ZuluString(),
        'data' => ['object' => $generation],
    ];
}

/**
 * Send a webhook the way Pixelforge does: the raw JSON body, signed with the signing secret.
 *
 * @param  array<string, mixed>  $event
 */
function postPixelforgeWebhook(array $event, ?string $secret = null, ?int $timestamp = null): TestResponse
{
    $body = (string) json_encode($event);
    $timestamp ??= now()->getTimestamp();
    $signature = hash_hmac('sha256', "{$timestamp}.{$body}", $secret ?? config('services.pixelforge.webhook_secret'));

    return test()->call('POST', route('webhooks.pixelforge'), server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_PIXELFORGE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ], content: $body);
}
