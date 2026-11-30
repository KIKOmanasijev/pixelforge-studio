<?php

namespace App\Http\Requests;

use App\Data\PixelforgeWebhookEventData;
use App\Enums\GenerationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The signature is checked by the VerifyPixelforgeSignature middleware before this runs.
 */
class PixelforgeWebhookRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'string'],
            'type' => ['required', 'string'],
            'data.object' => ['required_unless:type,ping', 'array'],
            'data.object.id' => ['required_with:data.object', 'string'],
            'data.object.status' => ['required_with:data.object', Rule::enum(GenerationStatus::class)],
        ];
    }

    public function toData(): PixelforgeWebhookEventData
    {
        /** @var array{id: string, type: string, data?: array{object?: array<string, mixed>}} $event */
        $event = $this->json()->all();

        return PixelforgeWebhookEventData::fromArray($event);
    }
}
