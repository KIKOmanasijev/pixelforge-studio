<?php

namespace App\Actions;

use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Repositories\GenerationRepository;
use App\ValueObjects\Money;

final readonly class FailGeneration
{
    public function __construct(private GenerationRepository $generations) {}

    /**
     * Mark a generation as failed when Pixelforge never accepted it. It costs nothing.
     * A generation Pixelforge has accepted is left alone: Pixelforge reports its outcome.
     */
    public function handle(Generation $generation, string $errorCode, string $errorMessage): Generation
    {
        return $this->generations->updateWithLock($generation, function (Generation $generation) use ($errorCode, $errorMessage): void {
            if ($generation->pixelforge_id !== null || ! $generation->status->canTransitionTo(GenerationStatus::Failed)) {
                return;
            }

            $generation->fill([
                'status' => GenerationStatus::Failed,
                'provider_cost' => Money::zero(),
                'charge' => Money::zero(),
                'error_code' => $errorCode,
                'error_message' => $errorMessage,
                'completed_at' => now(),
            ]);
        });
    }
}
