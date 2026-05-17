<?php

namespace App\Http\Requests\Customer;

use App\Services\OrderExportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderHistoryExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'format' => ['required', Rule::in(['csv', 'xlsx', 'pdf'])],
            'status' => ['nullable', Rule::in(['pending', 'processing', 'shipped', 'completed', 'cancelled'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'columns' => ['sometimes', 'array', 'min:1'],
            'columns.*' => ['required_with:columns', 'string', Rule::in(array_keys(OrderExportService::CUSTOMER_HISTORY_COLUMNS))],
        ];
    }
}
