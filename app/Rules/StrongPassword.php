<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (strlen($value) < 8) {
            $fail('密碼至少需要 8 個字元。');
            return;
        }

        $count = 0;
        if (preg_match('/[A-Z]/', $value)) $count++;
        if (preg_match('/[a-z]/', $value)) $count++;
        if (preg_match('/[0-9]/', $value)) $count++;
        if (preg_match('/[^A-Za-z0-9]/', $value)) $count++;

        if ($count < 3) {
            $fail('密碼需包含大寫字母、小寫字母、數字、特殊符號四類中的至少三類。');
        }
    }
}