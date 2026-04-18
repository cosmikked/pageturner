<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidIsbn implements ValidationRule
{
        public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->isValidIsbn($value)) {
            $fail('The ISBN must be 10 or 13 digits.');
        }
    }

    private function isValidIsbn(string $isbn): bool
    {
        // Remove hyphens and spaces
        $isbn = preg_replace('/[-\s]/', '', $isbn);
        
        // Check if it's either 10 or 13 characters long
        return strlen($isbn) === 10 || strlen($isbn) === 13;
    }
}