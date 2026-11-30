<?php

namespace App\Jobs;

use App\Actions\FailGeneration;
use App\Actions\UpdateGenerationFromPixelforge;
use App\Data\NewGenerationData;
use App\Facades\Pixelforge;
use App\Models\Generation;
use App\Services\Pixelforge\PixelforgeException;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SubmitGeneration implements ShouldQueue
{
    use Queueable;

    /**
     * Seconds to wait before retrying when Pixelforge doesn't say how long to wait.
     */
    private const int DEFAULT_RETRY_DELAY = 10;

    /**
     * Seconds to wait before retrying after an unexpected exception.
     */
    public int $backoff = 10;

    public function __construct(public Generation $generation) {}

    /**
     * Keep retrying rate limits, concurrency limits and overloads for a while, then give up.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addMinutes(15);
    }

    /**
     * Submit the generation to Pixelforge. Every attempt sends the same idempotency key,
     * so retrying never creates a second generation.
     */
    public function handle(UpdateGenerationFromPixelforge $updateGenerationFromPixelforge, FailGeneration $failGeneration): void
    {
        try {
            $pixelforgeGeneration = Pixelforge::createGeneration(
                NewGenerationData::fromGeneration($this->generation),
                $this->generation->uuid,
            );
        } catch (PixelforgeException $exception) {
            if ($exception->isRetryable()) {
                $this->release($exception->retryAfter ?? self::DEFAULT_RETRY_DELAY);
            } else {
                $failGeneration->handle($this->generation, $exception->errorCode, $exception->getMessage());
            }

            return;
        }

        $updateGenerationFromPixelforge->handle($this->generation, $pixelforgeGeneration);
    }

    /**
     * Pixelforge could not be reached in time, so the generation fails without a charge.
     */
    public function failed(?Throwable $exception): void
    {
        app(FailGeneration::class)->handle(
            $this->generation,
            'submission_failed',
            'Pixelforge was unavailable for too long. You were not charged; please try again.',
        );
    }
}
