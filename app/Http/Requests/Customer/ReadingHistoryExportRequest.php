<?php

namespace App\Http\Requests\Customer;

use App\Services\CustomerDataPortabilityService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReadingHistoryExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'format' => ['required', Rule::in(['csv', 'xlsx', 'pdf'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'activity_types' => ['sometimes', 'array', 'min:1'],
            'activity_types.*' => [
                'required_with:activity_types',
                'string',
                Rule::in(array_keys(CustomerDataPortabilityService::READING_HISTORY_ACTIVITY_TYPES)),
            ],
        ];
    }
}
