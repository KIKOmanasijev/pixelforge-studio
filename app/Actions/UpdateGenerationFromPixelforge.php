<?php

namespace App\Actions;

use App\Data\PixelforgeGenerationData;
use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Repositories\GenerationRepository;
use App\ValueObjects\Money;
use Illuminate\Container\Attributes\Config;

final readonly class UpdateGenerationFromPixelforge
{
    public function __construct(
        private GenerationRepository $generations,
        #[Config('services.pixelforge.markup_percent')] private int $markupPercent,
    ) {}

    /**
     * Apply what Pixelforge reports about a generation, from a webhook, the create response or polling.
     *
     * Reports arrive more than once and out of order, so the generation is locked and its status
     * only moves forward. The cost is recorded in the same locked update that marks the generation
     * finished, which can only happen once, so a generation is never charged twice.
     */
    public function handle(Generation $generation, PixelforgeGenerationData $pixelforgeGeneration): Generation
    {
        return $this->generations->updateWithLock($generation, function (Generation $generation) use ($pixelforgeGeneration): void {
            $generation->pixelforge_id = $pixelforgeGeneration->id;
            $generation->rates ??= $pixelforgeGeneration->rates->toArray();

            if (! $generation->status->canTransitionTo($pixelforgeGeneration->status)) {
                return;
            }

            $generation->status = $pixelforgeGeneration->status;
            $generation->started_at = $pixelforgeGeneration->startedAt;

            match ($pixelforgeGeneration->status) {
                GenerationStatus::Succeeded => $this->recordSuccess($generation, $pixelforgeGeneration),
                GenerationStatus::Failed => $this->recordFailure($generation, $pixelforgeGeneration),
                default => null,
            };
        });
    }

    private function recordSuccess(Generation $generation, PixelforgeGenerationData $pixelforgeGeneration): void
    {
        $generation->fill([
            'usage' => $pixelforgeGeneration->usage?->toArray(),
            'provider_cost' => $pixelforgeGeneration->cost(),
            'charge' => $pixelforgeGeneration->cost()->withMarkup($this->markupPercent),
            'image_url' => $pixelforgeGeneration->imageUrl,
            'image_url_expires_at' => $pixelforgeGeneration->imageUrlExpiresAt,
            'completed_at' => $pixelforgeGeneration->completedAt,
        ]);
    }

    private function recordFailure(Generation $generation, PixelforgeGenerationData $pixelforgeGeneration): void
    {
        $generation->fill([
            'provider_cost' => Money::zero(),
            'charge' => Money::zero(),
            'error_code' => $pixelforgeGeneration->errorCode,
            'error_message' => $pixelforgeGeneration->errorMessage,
            'completed_at' => $pixelforgeGeneration->completedAt,
        ]);
    }
}
