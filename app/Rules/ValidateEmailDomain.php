<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidateEmailDomain implements ValidationRule
{
    /**
     * التحقق من صحة البريد الإلكتروني ونطاقه الفعلي
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // 1. التحقق من الشكل النحوي
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $fail('صيغة البريد الإلكتروني غير صحيحة.');
            return;
        }

        // 2. استخراج النطاق
        $domain = strtolower(substr(strrchr($value, "@"), 1));
        if (!$domain) {
            $fail('صيغة البريد الإلكتروني غير صحيحة.');
            return;
        }

        // 3. التحقق من سجل MX باستخدام dns_get_record أولاً (أكثر توافقاً)
        $hasMx = false;

        if (function_exists('dns_get_record')) {
            $mxRecords = @dns_get_record($domain, DNS_MX);
            if (is_array($mxRecords) && count($mxRecords) > 0) {
                $hasMx = true;
            }
        }

        // إذا لم نتمكن من dns_get_record، نلجأ إلى checkdnsrr
        if (!$hasMx && function_exists('checkdnsrr')) {
            $hasMx = @checkdnsrr($domain, 'MX');
        }

        if (!$hasMx) {
            $fail('نطاق البريد الإلكتروني غير صالح أو لا يمكنه استقبال الرسائل. تأكد من كتابة النطاق بشكل صحيح.');
        }
    }
}