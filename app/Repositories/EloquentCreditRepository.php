<?php

namespace App\Repositories;

use App\Models\CreditPurchase;
use App\Models\User;
use App\ValueObjects\Money;
use App\ValueObjects\SignedMoney;
use Closure;
use Illuminate\Support\Facades\DB;

final class EloquentCreditRepository implements CreditRepository
{
    public function recordPurchase(User $user, Money $amount): CreditPurchase
    {
        return $user->creditPurchases()->create(['amount' => $amount]);
    }

    /**
     * A generation's charge is set once, in the same update that finishes it, so a null charge
     * means the generation is unfinished and its estimate is held instead.
     */
    public function balanceFor(User $user): SignedMoney
    {
        $purchased = (int) $user->creditPurchases()->sum('amount');
        $spent = (int) $user->generations()->sum(DB::raw('coalesce(charge, estimated_charge)'));

        return Money::fromNanodollars($purchased)->minus(Money::fromNanodollars($spent));
    }

    /**
     * Matches the balance: a generation without a charge is unfinished and holds its estimate.
     */
    public function heldFor(User $user): Money
    {
        return Money::fromNanodollars((int) $user->generations()->whereNull('charge')->sum('estimated_charge'));
    }

    /**
     * FOR UPDATE is ignored on SQLite, where the IMMEDIATE transaction already holds the
     * database's write lock (see the sqlite connection in config/database.php).
     */
    public function whileUserIsLocked(User $user, Closure $callback): mixed
    {
        return DB::transaction(function () use ($user, $callback): mixed {
            User::query()->lockForUpdate()->findOrFail($user->id);

            return $callback();
        });
    }
}
