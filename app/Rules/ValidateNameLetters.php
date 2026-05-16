<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidateNameLetters implements ValidationRule
{
    /**
     * السماح بالحروف العربية والإنجليزية والمسافات فقط.
     * النمط يسمح بحرف واحد أو أكثر من أي لغة (عربية/إنجليزية) ومسافات بينها.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // تسمح بالحروف العربية والإنجليزية والمسافات (بما في ذلك المسافات المتعددة بين الأسماء)
        if (!preg_match('/^[\p{Arabic}a-zA-Z\s]+$/u', $value)) {
            $fail('الاسم يجب أن يحتوي على حروف فقط (عربية أو إنجليزية) دون أرقام أو رموز.');
        }
    }
}