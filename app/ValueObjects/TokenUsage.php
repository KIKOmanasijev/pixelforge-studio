<?php

namespace App\ValueObjects;

/**
 * How many tokens of each type a generation used (or may use, for an estimate).
 */
final readonly class TokenUsage
{
    public function __construct(
        public int $inputTextTokens,
        public int $inputImageTokens,
        public int $outputTokens,
        public int $reasoningTokens,
    ) {}

    /**
     * @param  array{input_text_tokens: int, input_image_tokens: int, output_tokens: int, reasoning_tokens: int}  $usage
     */
    public static function fromArray(array $usage): self
    {
        return new self(
            inputTextTokens: $usage['input_text_tokens'],
            inputImageTokens: $usage['input_image_tokens'],
            outputTokens: $usage['output_tokens'],
            reasoningTokens: $usage['reasoning_tokens'],
        );
    }

    /**
     * The exact cost of these tokens at the given rates. Each rate is per 1M tokens, so the
     * products are summed first and divided once, rounding half up to the nearest nanodollar.
     */
    public function costAt(TokenRates $rates): Money
    {
        $nanodollarsPerMillionTokens = $this->inputTextTokens * $rates->inputTextTokens->nanodollars
            + $this->inputImageTokens * $rates->inputImageTokens->nanodollars
            + $this->outputTokens * $rates->outputTokens->nanodollars
            + $this->reasoningTokens * $rates->reasoningTokens->nanodollars;

        return Money::fromNanodollars(intdiv($nanodollarsPerMillionTokens + 500_000, 1_000_000));
    }

    public function total(): int
    {
        return $this->inputTextTokens + $this->inputImageTokens + $this->outputTokens + $this->reasoningTokens;
    }

    /**
     * @return array{input_text_tokens: int, input_image_tokens: int, output_tokens: int, reasoning_tokens: int, total_tokens: int}
     */
    public function toArray(): array
    {
        return [
            'input_text_tokens' => $this->inputTextTokens,
            'input_image_tokens' => $this->inputImageTokens,
            'output_tokens' => $this->outputTokens,
            'reasoning_tokens' => $this->reasoningTokens,
            'total_tokens' => $this->total(),
        ];
    }
}
