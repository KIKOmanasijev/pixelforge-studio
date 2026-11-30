<?php

namespace App\Repositories;

use App\Data\PixelforgeWebhookEventData;
use App\Models\Generation;
use App\Models\PixelforgeWebhookEvent;

final class EloquentPixelforgeWebhookEventRepository implements PixelforgeWebhookEventRepository
{
    public function exists(string $eventId): bool
    {
        return PixelforgeWebhookEvent::query()->whereKey($eventId)->exists();
    }

    public function record(PixelforgeWebhookEventData $event, ?Generation $generation): void
    {
        PixelforgeWebhookEvent::createOrFirst(['id' => $event->id], [
            'generation_id' => $generation?->id,
            'type' => $event->type,
            'payload' => $event->payload,
        ]);
    }
}
