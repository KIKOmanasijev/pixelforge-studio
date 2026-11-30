<?php

namespace App\Actions;

use App\Data\NewGenerationData;
use App\Jobs\SubmitGeneration;
use App\Models\Generation;
use App\Models\User;
use App\Repositories\CreditRepository;
use App\Repositories\GenerationRepository;
use App\ValueObjects\Balance;
use App\ValueObjects\Money;
use Illuminate\Validation\ValidationException;

final readonly class CreateGeneration
{
    public function __construct(
        private GenerationRepository $generations,
        private CreditRepository $credits,
        private EstimateGenerationCharge $estimateGenerationCharge,
    ) {}

    /**
     * Record the generation with its estimate, then submit it to Pixelforge in the background.
     *
     * The user must be able to afford the estimate. The balance is checked and the generation
     * created under a write lock (the user's row on MySQL and Postgres, the database on SQLite),
     * so two submissions at once cannot both spend the same credits. From then on the generation
     * holds its estimate until it finishes.
     *
     * @throws ValidationException when the user's credits do not cover the estimate.
     */
    public function handle(User $user, NewGenerationData $data): Generation
    {
        $estimatedCharge = $this->estimateGenerationCharge->handle($data);

        $generation = $this->credits->whileUserIsLocked($user, function () use ($user, $data, $estimatedCharge): Generation {
            $this->ensureUserCanAfford($user, $estimatedCharge);

            return $this->generations->create($user, $data, $estimatedCharge);
        });

        SubmitGeneration::dispatch($generation);

        return $generation;
    }

    /**
     * @throws ValidationException
     */
    private function ensureUserCanAfford(User $user, Money $estimatedCharge): void
    {
        $balance = $this->credits->balanceFor($user);

        if ($balance->covers($estimatedCharge)) {
            return;
        }

        throw ValidationException::withMessages([
            'credits' => __('Not enough credits: this image can cost up to :estimate, and you have :balance available.', [
                'estimate' => $estimatedCharge->format(),
                'balance' => $this->formatBalance($balance),
            ]),
        ]);
    }

    /**
     * The balance for people to read, with a leading minus when the user owes credits, e.g. "-$0.07".
     */
    private function formatBalance(Balance $balance): string
    {
        $formatted = Money::fromNanodollars(abs($balance->nanodollars))->format();

        return $balance->nanodollars < 0 ? "-{$formatted}" : $formatted;
    }
}
