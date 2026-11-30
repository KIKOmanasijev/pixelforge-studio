<?php

namespace App\Repositories;

use App\Models\CreditPurchase;
use App\Models\User;
use App\ValueObjects\Balance;
use App\ValueObjects\Money;
use Closure;

interface CreditRepository
{
    public function recordPurchase(User $user, Money $amount): CreditPurchase;

    /**
     * The credits the user bought minus what their generations cost. An unfinished generation
     * holds its worst-case estimate; a finished one costs its charge, which is zero when it failed.
     * It is derived from the purchases and generations every time, so it can never drift.
     */
    public function balanceFor(User $user): Balance;

    /**
     * Run the callback in a transaction while the user's row is locked, so decisions that spend
     * the user's credits (checking the balance, then creating a generation) happen one at a time.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function whileUserIsLocked(User $user, Closure $callback): mixed;
}
