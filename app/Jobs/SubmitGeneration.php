<?php

namespace App\Jobs;

use App\Actions\FailGeneration;
use App\Actions\UpdateGenerationFromPixelforge;
use App\Data\NewGenerationData;
use App\Facades\Pixelforge;
use App\Models\Generation;
use App\Repositories\GenerationRepository;
use App\Services\Pixelforge\PixelforgeException;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SubmitGeneration implements ShouldQueue
{
    use Queueable;

    /**
     * Pixelforge allows this many generations queued or processing at once, per account.
     */
    private const int PIXELFORGE_CONCURRENCY_LIMIT = 3;

    /**
     * Seconds to wait for a free slot before checking again.
     */
    private const int WAIT_FOR_SLOT_SECONDS = 5;

    /**
     * The longest wait between retries, in seconds.
     */
    private const int MAX_BACKOFF_SECONDS = 60;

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
    public function handle(
        GenerationRepository $generations,
        UpdateGenerationFromPixelforge $updateGenerationFromPixelforge,
        FailGeneration $failGeneration,
    ): void {
        if ($generations->countInFlight() >= self::PIXELFORGE_CONCURRENCY_LIMIT) {
            $this->release(self::WAIT_FOR_SLOT_SECONDS);

            return;
        }

        try {
            $pixelforgeGeneration = Pixelforge::createGeneration(
                NewGenerationData::fromGeneration($this->generation),
                $this->generation->uuid,
            );
        } catch (PixelforgeException $exception) {
            if ($exception->isRetryable()) {
                $this->release($this->retryDelay($exception));

                return;
            }

            if (! $exception->isAboutTheRequest()) {
                report($exception);
            }

            $failGeneration->handle($this->generation, $exception->errorCode, $exception->isAboutTheRequest()
                ? $exception->getMessage()
                : __('Something went wrong on our side. You were not charged; please try again.'));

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
            Generation::SUBMISSION_FAILED,
            __('Pixelforge was unavailable for too long. You were not charged; please try again.'),
        );
    }

    /**
     * Wait at least as long as Pixelforge asks, and longer after each attempt.
     */
    private function retryDelay(PixelforgeException $exception): int
    {
        return max($exception->retryAfter ?? 0, min(2 ** $this->attempts(), self::MAX_BACKOFF_SECONDS));
    }
}
