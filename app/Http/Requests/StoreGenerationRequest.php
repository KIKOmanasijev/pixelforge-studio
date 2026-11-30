<?php

namespace App\Http\Requests;

use App\Data\NewGenerationData;
use App\Enums\ImageQuality;
use App\Enums\ImageSize;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGenerationRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'prompt' => ['required', 'string', 'max:4000'],
            'size' => ['required', Rule::enum(ImageSize::class)],
            'quality' => ['required', Rule::enum(ImageQuality::class)],
            'reference_images' => ['array', 'list', 'max:4'],
            'reference_images.*' => ['required', 'url:http,https', 'max:2048'],
        ];
    }

    public function toData(): NewGenerationData
    {
        return new NewGenerationData(
            prompt: $this->string('prompt')->toString(),
            size: ImageSize::from($this->validated('size')),
            quality: ImageQuality::from($this->validated('quality')),
            referenceImages: array_values($this->array('reference_images')),
        );
    }
}
