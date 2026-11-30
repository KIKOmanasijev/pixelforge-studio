<?php

namespace App\Data;

use Illuminate\Support\Str;

/**
 * A webhook event Pixelforge delivered.
 */
final readonly class PixelforgeWebhookEventData
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $id,
        public string $type,
        public array $payload,
        public ?PixelforgeGenerationData $generation,
    ) {}

    /**
     * @param  array{id: string, type: string, data?: array{object?: array<string, mixed>}}  $event
     */
    public static function fromArray(array $event): self
    {
        $isGenerationEvent = Str::startsWith($event['type'], 'generation.') && isset($event['data']['object']);

        return new self(
            id: $event['id'],
            type: $event['type'],
            payload: $event,
            generation: $isGenerationEvent ? PixelforgeGenerationData::fromArray($event['data']['object']) : null,
        );
    }
}
