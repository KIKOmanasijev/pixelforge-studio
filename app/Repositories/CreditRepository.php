<?php

namespace App\Repositories;

use App\Models\CreditPurchase;
use App\Models\User;
use App\ValueObjects\Money;
use App\ValueObjects\SignedMoney;
use Closure;

interface CreditRepository
{
    public function recordPurchase(User $user, Money $amount): CreditPurchase;

    /**
     * The credits the user bought minus what their generations cost. An unfinished generation
     * holds its worst-case estimate; a finished one costs its charge, which is zero when it failed.
     * It is derived from the purchases and generations every time, so it can never drift.
     */
    public function balanceFor(User $user): SignedMoney;

    /**
     * The estimates held by the user's unfinished generations, already left out of their balance.
     */
    public function heldFor(User $user): Money;

    /**
     * Run the callback in a transaction that holds a write lock, so decisions that spend the
     * user's credits (checking the balance, then creating a generation) happen one at a time.
     * On MySQL and Postgres the user's row is locked (SELECT ... FOR UPDATE). SQLite has no row
     * locks; it relies on its database-level write lock, taken when the transaction begins
     * because the connection uses IMMEDIATE transactions.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function whileUserIsLocked(User $user, Closure $callback): mixed;
}
