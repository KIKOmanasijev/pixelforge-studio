<?php

namespace App\Http\Requests\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ShowAdminReportRequest extends FormRequest
{
    /**
     * The longest range Pixelforge reports usage for, in days.
     */
    public const int MAX_DAYS = 92;

    /**
     * The range shown when none is chosen, in days, ending today.
     */
    public const int DEFAULT_DAYS = 30;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'required_with:end_date', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'required_with:start_date', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->startDate()->diffInDays($this->endDate()) + 1 > self::MAX_DAYS) {
                    $validator->errors()->add('end_date', __('The date range can cover at most :days days.', ['days' => self::MAX_DAYS]));
                }
            },
        ];
    }

    /**
     * The first UTC day of the report: the chosen start date, or 30 days ago.
     */
    public function startDate(): CarbonImmutable
    {
        return $this->filled('start_date')
            ? CarbonImmutable::parse($this->string('start_date')->toString(), 'UTC')
            : $this->endDate()->subDays(self::DEFAULT_DAYS - 1);
    }

    /**
     * The last UTC day of the report, inclusive: the chosen end date, or today.
     */
    public function endDate(): CarbonImmutable
    {
        return $this->filled('end_date')
            ? CarbonImmutable::parse($this->string('end_date')->toString(), 'UTC')
            : CarbonImmutable::today('UTC');
    }
}
