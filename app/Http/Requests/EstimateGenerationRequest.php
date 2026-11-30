<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class EstimateGenerationRequest extends StoreGenerationRequest
{
    /**
     * The same rules as creating a generation, except the prompt may still be empty,
     * because the estimate is shown while the user is typing.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'prompt' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
