<?php

namespace App\Actions;

use App\Data\NewGenerationData;
use App\Jobs\SubmitGeneration;
use App\Models\Generation;
use App\Models\User;
use App\Repositories\GenerationRepository;

final readonly class CreateGeneration
{
    public function __construct(
        private GenerationRepository $generations,
        private EstimateGenerationCharge $estimateGenerationCharge,
    ) {}

    /**
     * Record the generation with its estimate, then submit it to Pixelforge in the background.
     */
    public function handle(User $user, NewGenerationData $data): Generation
    {
        $generation = $this->generations->create($user, $data, $this->estimateGenerationCharge->handle($data));

        SubmitGeneration::dispatch($generation);

        return $generation;
    }
}
