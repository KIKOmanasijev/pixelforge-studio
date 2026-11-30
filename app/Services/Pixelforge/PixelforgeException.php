<?php

namespace App\Services\Pixelforge;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use RuntimeException;

final class PixelforgeException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly ?int $status = null,
        public readonly ?int $retryAfter = null,
        ?ConnectionException $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }

    public static function fromResponse(Response $response): self
    {
        $retryAfter = $response->header('Retry-After');

        return new self(
            message: $response->json('error.message') ?? 'Pixelforge returned an unexpected error.',
            errorCode: $response->json('error.code') ?? 'unknown_error',
            status: $response->status(),
            retryAfter: is_numeric($retryAfter) ? (int) $retryAfter : null,
        );
    }

    public static function connectionFailed(ConnectionException $exception): self
    {
        return new self('Could not connect to Pixelforge.', 'connection_failed', previous: $exception);
    }

    /**
     * Whether the same request can succeed if it is sent again later:
     * connection failures, rate and concurrency limits, and overloads.
     */
    public function isRetryable(): bool
    {
        return match (true) {
            $this->status === null => true,
            $this->errorCode === 'daily_limit_exceeded' => false,
            $this->status === 429 => true,
            default => $this->status >= 500,
        };
    }

    /**
     * Whether Pixelforge turned down this particular request (its prompt or the daily quota),
     * rather than something being wrong on our side, such as our API key or parameters.
     */
    public function isAboutTheRequest(): bool
    {
        return in_array($this->errorCode, ['content_policy_violation', 'daily_limit_exceeded'], true);
    }
}
