<?php

namespace App\Http\Requests\Admin;

use App\Services\UserExportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'format' => ['required', Rule::in(['csv', 'xlsx', 'pdf'])],
            'role' => ['nullable', Rule::in(['customer', 'admin'])],
            'verification_status' => ['nullable', Rule::in(['verified', 'unverified'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'redaction_mode' => ['required', Rule::in(array_keys(UserExportService::REDACTION_MODES))],
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['required', 'string', Rule::in(array_keys(UserExportService::AVAILABLE_COLUMNS))],
        ];
    }
}
