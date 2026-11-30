<?php

namespace App\Data;

use App\Enums\GenerationStatus;
use App\ValueObjects\Money;
use App\ValueObjects\TokenRates;
use App\ValueObjects\TokenUsage;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * A generation as Pixelforge reports it, in an API response or a webhook.
 */
final readonly class PixelforgeGenerationData
{
    /**
     * The metadata key that links a Pixelforge generation to our own generation.
     */
    public const string GENERATION_UUID_KEY = 'generation_uuid';

    /**
     * @param  array<string, string>  $metadata
     */
    public function __construct(
        public string $id,
        public GenerationStatus $status,
        public array $metadata,
        public TokenRates $rates,
        public ?TokenUsage $usage,
        public ?string $imageUrl,
        public ?CarbonImmutable $imageUrlExpiresAt,
        public ?string $errorCode,
        public ?string $errorMessage,
        public ?CarbonImmutable $startedAt,
        public ?CarbonImmutable $completedAt,
    ) {}

    /**
     * @param  array<string, mixed>  $generation
     */
    public static function fromArray(array $generation): self
    {
        $error = $generation['error'] ?? null;

        if ($generation['status'] === GenerationStatus::Succeeded->value && ! isset($generation['usage'])) {
            throw new InvalidArgumentException("Pixelforge reported {$generation['id']} as succeeded without its usage.");
        }

        return new self(
            id: $generation['id'],
            status: GenerationStatus::from($generation['status']),
            metadata: $generation['metadata'] ?? [],
            rates: TokenRates::fromArray($generation['rates']),
            usage: isset($generation['usage']) ? TokenUsage::fromArray($generation['usage']) : null,
            imageUrl: $generation['image_url'] ?? null,
            imageUrlExpiresAt: self::parseDate($generation['image_url_expires_at'] ?? null),
            errorCode: is_array($error) ? $error['code'] : null,
            errorMessage: is_array($error) ? $error['message'] : null,
            startedAt: self::parseDate($generation['started_at'] ?? null),
            completedAt: self::parseDate($generation['completed_at'] ?? null),
        );
    }

    /**
     * The uuid of our own generation, which we send to Pixelforge as metadata.
     */
    public function generationUuid(): ?string
    {
        return $this->metadata[self::GENERATION_UUID_KEY] ?? null;
    }

    /**
     * What Pixelforge charged for this generation, at the rates fixed when it was created.
     * Only succeeded generations have usage, so failed and unfinished ones cost nothing.
     */
    public function cost(): Money
    {
        return $this->usage?->costAt($this->rates) ?? Money::zero();
    }

    private static function parseDate(mixed $value): ?CarbonImmutable
    {
        return is_string($value) ? CarbonImmutable::parse($value) : null;
    }
}
