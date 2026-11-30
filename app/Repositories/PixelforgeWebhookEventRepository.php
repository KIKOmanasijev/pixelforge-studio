<?php

namespace App\Repositories;

use App\Data\PixelforgeWebhookEventData;
use App\Models\Generation;

interface PixelforgeWebhookEventRepository
{
    public function exists(string $eventId): bool;

    /**
     * Record an event. Recording an event that is already recorded does nothing.
     */
    public function record(PixelforgeWebhookEventData $event, ?Generation $generation): void;
}
