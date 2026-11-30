<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Every webhook event Pixelforge delivered, keyed by its event id so each one is handled once.
 *
 * @property string $id
 * @property int|null $generation_id
 * @property string $type
 * @property array<string, mixed> $payload
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['id', 'generation_id', 'type', 'payload'])]
class PixelforgeWebhookEvent extends Model
{
    public const null UPDATED_AT = null;

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @return BelongsTo<Generation, $this>
     */
    public function generation(): BelongsTo
    {
        return $this->belongsTo(Generation::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}
