<?php

namespace App\Models;

use App\Casts\AsMoney;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Database\Factories\CreditPurchaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Credits a user bought. Purchases are fake: no payment provider is involved.
 *
 * @property int $id
 * @property int|null $user_id Null once the user deleted their account; the purchase is kept.
 * @property Money $amount
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['amount'])]
class CreditPurchase extends Model
{
    /** @use HasFactory<CreditPurchaseFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => AsMoney::class,
        ];
    }
}
