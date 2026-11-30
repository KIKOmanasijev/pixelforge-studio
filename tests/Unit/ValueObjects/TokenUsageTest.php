<?php

use App\ValueObjects\TokenRates;
use App\ValueObjects\TokenUsage;

it('costs tokens exactly at Pixelforge rates', function () {
    $rates = TokenRates::fromArray([
        'input_text_tokens' => '5.00',
        'input_image_tokens' => '10.00',
        'output_tokens' => '40.00',
        'reasoning_tokens' => '12.50',
    ]);

    // The "most a generation can cost" worked example from the Pixelforge docs.
    $usage = new TokenUsage(inputTextTokens: 115, inputImageTokens: 1530, outputTokens: 6450, reasoningTokens: 8000);

    expect($usage->costAt($rates)->toDecimal())->toBe('0.373875000');
});
