<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'import_file' => ['required', 'file', 'mimes:csv,xlsx'],
            'duplicate_strategy' => ['required', Rule::in(['skip', 'update'])],
            'role' => ['required', Rule::in(['customer', 'admin'])],
            'default_password' => ['required', 'string', 'min:8'],
        ];
    }
}
