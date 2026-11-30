<?php

namespace App\Actions;

use App\Facades\Pixelforge;
use App\Repositories\GenerationRepository;
use App\Services\Pixelforge\PixelforgeException;

final readonly class SyncPendingGenerations
{
    /**
     * How long an unfinished generation may go without an update before Pixelforge is asked about it.
     */
    private const int STALE_AFTER_MINUTES = 3;

    /**
     * How many generations to check per run, to stay well within Pixelforge's rate limit.
     */
    private const int BATCH_SIZE = 20;

    public function __construct(
        private GenerationRepository $generations,
        private UpdateGenerationFromPixelforge $updateGenerationFromPixelforge,
    ) {}

    /**
     * Webhook delivery is not guaranteed, so poll Pixelforge for generations that went quiet.
     * Each one is marked as checked, so the next run moves on to others.
     *
     * @return int The number of generations checked.
     */
    public function handle(): int
    {
        $staleGenerations = $this->generations->unfinishedNotUpdatedSince(
            now()->subMinutes(self::STALE_AFTER_MINUTES),
            self::BATCH_SIZE,
        );

        foreach ($staleGenerations as $generation) {
            try {
                $this->updateGenerationFromPixelforge->handle(
                    $generation,
                    Pixelforge::findGeneration((string) $generation->pixelforge_id),
                );
            } catch (PixelforgeException $exception) {
                report($exception);
            } finally {
                $this->generations->touch($generation);
            }
        }

        return $staleGenerations->count();
    }
}
