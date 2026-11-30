<?php

use App\ValueObjects\WebhookSignature;
use Carbon\CarbonImmutable;

function signatureHeader(string $payload, string $secret, int $timestamp): string
{
    return "t={$timestamp},v1=".hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
}

it('accepts a payload signed with the secret', function () {
    $now = CarbonImmutable::parse('2026-11-30 12:00:00');
    $signature = WebhookSignature::fromHeader(signatureHeader('{"id":"evt_1"}', 'whsec_secret', $now->getTimestamp()));

    expect($signature->isValid('{"id":"evt_1"}', 'whsec_secret', $now))->toBeTrue();
});

it('rejects a signature that does not match', function (string $payload, string $secret, int $secondsAgo) {
    $now = CarbonImmutable::parse('2026-11-30 12:00:00');
    $signature = WebhookSignature::fromHeader(signatureHeader('{"id":"evt_1"}', 'whsec_secret', $now->getTimestamp() - $secondsAgo));

    expect($signature->isValid($payload, $secret, $now))->toBeFalse();
})->with([
    'a changed body' => ['{"id":"evt_2"}', 'whsec_secret', 0],
    'another secret' => ['{"id":"evt_1"}', 'whsec_other', 0],
    'an old timestamp' => ['{"id":"evt_1"}', 'whsec_secret', 301],
    'an empty secret' => ['{"id":"evt_1"}', '', 0],
]);

it('rejects a malformed header', function () {
    expect(WebhookSignature::fromHeader('garbage')->isValid('{}', 'whsec_secret', CarbonImmutable::now()))->toBeFalse();
});
