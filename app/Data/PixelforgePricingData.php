<?php

namespace App\Data;

use App\ValueObjects\TokenRates;

/**
 * Pixelforge's current rates and the rules for how many tokens a generation uses.
 */
final readonly class PixelforgePricingData
{
    /**
     * @param  array<string, array<string, int>>  $outputTokens  Exact output tokens, by quality then size.
     * @param  array<string, array{min: int, max: int}>  $reasoningTokens  Reasoning token range, by quality.
     */
    public function __construct(
        public TokenRates $rates,
        public int $charactersPerTextToken,
        public float $textTokenVariance,
        public int $tokensPerReferenceImage,
        public array $outputTokens,
        public array $reasoningTokens,
    ) {}

    /**
     * @param  array{rates: array{input_text_tokens: string, input_image_tokens: string, output_tokens: string, reasoning_tokens: string}, tokens: array{characters_per_text_token: int, text_token_variance: float, per_reference_image: int, output: array<string, array<string, int>>, reasoning: array<string, array{min: int, max: int}>}}  $pricing
     */
    public static function fromArray(array $pricing): self
    {
        return new self(
            rates: TokenRates::fromArray($pricing['rates']),
            charactersPerTextToken: $pricing['tokens']['characters_per_text_token'],
            textTokenVariance: $pricing['tokens']['text_token_variance'],
            tokensPerReferenceImage: $pricing['tokens']['per_reference_image'],
            outputTokens: $pricing['tokens']['output'],
            reasoningTokens: $pricing['tokens']['reasoning'],
        );
    }
}
