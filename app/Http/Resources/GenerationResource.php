<?php

namespace App\Http\Resources;

use App\Models\Generation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Amounts are decimal US dollar strings with nine decimals, e.g. "0.046125000".
 *
 * @mixin Generation
 */
class GenerationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageIsAvailable = $this->image_url !== null && $this->image_url_expires_at?->isFuture();

        return [
            'id' => $this->id,
            'prompt' => $this->prompt,
            'size' => $this->size,
            'quality' => $this->quality,
            'reference_images' => $this->reference_images,
            'status' => $this->status,
            'estimated_charge' => $this->estimated_charge->toDecimal(),
            'charge' => $this->charge?->toDecimal(),
            'image_url' => $imageIsAvailable ? $this->image_url : null,
            'image_expired' => $this->image_url !== null && ! $imageIsAvailable,
            'error' => $this->error_code === null ? null : [
                'code' => $this->error_code,
                'message' => $this->error_message,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
        ];
    }
}
