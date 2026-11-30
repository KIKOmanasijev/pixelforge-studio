<?php

namespace App\ValueObjects;

use Carbon\CarbonInterface;

/**
 * The Pixelforge-Signature header: "t=<unix timestamp>,v1=<hex HMAC-SHA256 of '<timestamp>.<raw body>'>".
 */
final readonly class WebhookSignature
{
    /**
     * Older signatures are rejected so a captured request cannot be replayed later.
     */
    private const int TOLERANCE_SECONDS = 300;

    private function __construct(
        public int $timestamp,
        public string $signature,
    ) {}

    public static function fromHeader(string $header): self
    {
        $parts = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            $parts[$key] = $value;
        }

        return new self((int) ($parts['t'] ?? 0), $parts['v1'] ?? '');
    }

    public function isValid(string $payload, string $secret, CarbonInterface $now): bool
    {
        if ($secret === '' || abs($now->getTimestamp() - $this->timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', "{$this->timestamp}.{$payload}", $secret), $this->signature);
    }
}
