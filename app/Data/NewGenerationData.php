<?php

namespace App\Data;

use App\Enums\ImageQuality;
use App\Enums\ImageSize;
use App\Models\Generation;

/**
 * What a user asks Pixelforge to generate.
 */
final readonly class NewGenerationData
{
    /**
     * @param  list<string>  $referenceImages
     */
    public function __construct(
        public string $prompt,
        public ImageSize $size,
        public ImageQuality $quality,
        public array $referenceImages = [],
    ) {}

    public static function fromGeneration(Generation $generation): self
    {
        return new self(
            prompt: $generation->prompt,
            size: $generation->size,
            quality: $generation->quality,
            referenceImages: $generation->reference_images,
        );
    }
}
