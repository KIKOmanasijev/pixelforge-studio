<?php

namespace App\ValueObjects;

/**
 * What Pixelforge charges per 1M tokens of each type.
 */
final readonly class TokenRates
{
    public function __construct(
        public Money $inputTextTokens,
        public Money $inputImageTokens,
        public Money $outputTokens,
        public Money $reasoningTokens,
    ) {}

    /**
     * @param  array{input_text_tokens: string, input_image_tokens: string, output_tokens: string, reasoning_tokens: string}  $rates
     */
    public static function fromArray(array $rates): self
    {
        return new self(
            inputTextTokens: Money::fromDecimal($rates['input_text_tokens']),
            inputImageTokens: Money::fromDecimal($rates['input_image_tokens']),
            outputTokens: Money::fromDecimal($rates['output_tokens']),
            reasoningTokens: Money::fromDecimal($rates['reasoning_tokens']),
        );
    }

    /**
     * @return array{input_text_tokens: string, input_image_tokens: string, output_tokens: string, reasoning_tokens: string}
     */
    public function toArray(): array
    {
        return [
            'input_text_tokens' => $this->inputTextTokens->toDecimal(),
            'input_image_tokens' => $this->inputImageTokens->toDecimal(),
            'output_tokens' => $this->outputTokens->toDecimal(),
            'reasoning_tokens' => $this->reasoningTokens->toDecimal(),
        ];
    }
}
