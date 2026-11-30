<?php

namespace App\Enums;

enum GenerationStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    /**
     * Succeeded and failed generations never change again.
     */
    public function isFinal(): bool
    {
        return $this === self::Succeeded || $this === self::Failed;
    }

    /**
     * Statuses only move forward: queued → processing → succeeded or failed.
     * This keeps late or duplicate updates from moving a generation back.
     */
    public function canTransitionTo(self $next): bool
    {
        return ! $this->isFinal() && $next->stage() > $this->stage();
    }

    private function stage(): int
    {
        return match ($this) {
            self::Queued => 0,
            self::Processing => 1,
            self::Succeeded, self::Failed => 2,
        };
    }
}
