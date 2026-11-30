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
     * Only generation events carry a generation; other events (such as a dashboard "ping") are just acknowledged.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $isGenerationEvent = $this->string('type')->startsWith('generation.');

        return [
            'id' => ['required', 'string'],
            'type' => ['required', 'string'],
            'data.object' => [Rule::excludeUnless($isGenerationEvent), 'required', 'array'],
            'data.object.id' => [Rule::excludeUnless($isGenerationEvent), 'required', 'string'],
            'data.object.status' => [Rule::excludeUnless($isGenerationEvent), 'required', Rule::enum(GenerationStatus::class)],
        ];
    }

    public function toData(): PixelforgeWebhookEventData
    {
        /** @var array{id: string, type: string, data?: array{object?: array<string, mixed>}} $event */
        $event = $this->json()->all();

        return PixelforgeWebhookEventData::fromArray($event);
    }
}
