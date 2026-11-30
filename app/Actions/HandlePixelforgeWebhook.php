<?php

namespace App\Actions;

use App\Data\PixelforgeGenerationData;
use App\Data\PixelforgeWebhookEventData;
use App\Models\Generation;
use App\Repositories\GenerationRepository;
use App\Repositories\PixelforgeWebhookEventRepository;

final readonly class HandlePixelforgeWebhook
{
    public function __construct(
        private PixelforgeWebhookEventRepository $webhookEvents,
        private GenerationRepository $generations,
        private UpdateGenerationFromPixelforge $updateGenerationFromPixelforge,
    ) {}

    /**
     * Apply a webhook event to its generation, once.
     *
     * An event already recorded is skipped. The event is recorded only after it has been
     * applied, so if applying fails, Pixelforge's retry is processed instead of skipped.
     * Applying is safe to repeat, so two copies arriving at the same moment are harmless.
     */
    public function handle(PixelforgeWebhookEventData $event): void
    {
        if ($this->webhookEvents->exists($event->id)) {
            return;
        }

        $generation = $event->generation ? $this->applyToGeneration($event->generation) : null;

        $this->webhookEvents->record($event, $generation);
    }

    /**
     * Events for generations we don't know (for example created with another API key) are only recorded.
     */
    private function applyToGeneration(PixelforgeGenerationData $pixelforgeGeneration): ?Generation
    {
        $generation = $this->generations->findForPixelforgeGeneration($pixelforgeGeneration);

        return $generation
            ? $this->updateGenerationFromPixelforge->handle($generation, $pixelforgeGeneration)
            : null;
    }
}
