<?php

namespace App\Http\Requests;

use App\Enums\CreditPack;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCreditPurchaseRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'pack' => ['required', 'integer', Rule::enum(CreditPack::class)],
        ];
    }

    public function pack(): CreditPack
    {
        return CreditPack::from($this->integer('pack'));
    }
}
