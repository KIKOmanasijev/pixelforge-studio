<?php

namespace App\Data;

/**
 * One user's generation totals. The user is null once they deleted their account; their
 * generations are kept, so the money still adds up.
 */
final readonly class UserTotalsData
{
    public function __construct(
        public ?int $userId,
        public ?string $name,
        public ?string $email,
        public GenerationTotalsData $totals,
    ) {}

    public function plus(GenerationTotalsData $totals): self
    {
        return new self($this->userId, $this->name, $this->email, $this->totals->plus($totals));
    }

    /**
     * @return array{user_id: int|null, name: string|null, email: string|null, totals: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'name' => $this->name,
            'email' => $this->email,
            'totals' => $this->totals->toArray(),
        ];
    }
}
