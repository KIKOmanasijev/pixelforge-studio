<?php

namespace App\Actions;

use App\Data\NewGenerationData;
use App\Facades\Pixelforge;
use App\ValueObjects\Money;
use App\ValueObjects\TokenUsage;
use Illuminate\Container\Attributes\Config;

final readonly class EstimateGenerationCharge
{
    public function __construct(
        #[Config('services.pixelforge.markup_percent')] private int $markupPercent,
    ) {}

    /**
     * The most the user can be charged for a generation.
     *
     * Image and output tokens are exact. Text and reasoning tokens are only known once the
     * generation finishes, so their worst case is used: the text estimate plus its variance,
     * and the maximum reasoning tokens for the quality. The final charge is never higher,
     * unless Pixelforge raises its rates between the estimate and the submission.
     */
    public function handle(NewGenerationData $data): Money
    {
        $pricing = Pixelforge::pricing();

        $estimatedTextTokens = (int) ceil(mb_strlen($data->prompt) / $pricing->charactersPerTextToken);

        $maximumUsage = new TokenUsage(
            inputTextTokens: (int) ceil($estimatedTextTokens * (1 + $pricing->textTokenVariance)),
            inputImageTokens: count($data->referenceImages) * $pricing->tokensPerReferenceImage,
            outputTokens: $pricing->outputTokens[$data->quality->value][$data->size->value],
            reasoningTokens: $pricing->reasoningTokens[$data->quality->value]['max'],
        );

        return $maximumUsage->costAt($pricing->rates)->withMarkup($this->markupPercent);
    }
}
