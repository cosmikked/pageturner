<?php

namespace App\Http\Requests\Admin;

use App\Services\OrderExportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'format' => ['required', Rule::in(['csv', 'xlsx', 'pdf'])],
            'status' => ['nullable', Rule::in(['pending', 'processing', 'shipped', 'completed', 'cancelled'])],
            'customer_id' => ['nullable', 'integer', 'exists:users,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['required', 'string', Rule::in(array_keys(OrderExportService::ADMIN_ORDER_COLUMNS))],
        ];
    }
}
