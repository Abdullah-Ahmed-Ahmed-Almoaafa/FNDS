<?php

namespace App\Services\Translation\Contracts;

interface TranslatorInterface
{
    /**
     * ترجمة النص إلى اللغة المطلوبة.
     *
     * @param string $text النص المراد ترجمته
     * @param string $target لغة الهدف (مثل 'en', 'ar')
     * @param string|null $source لغة المصدر (اختياري، null للاكتشاف التلقائي)
     * @return string النص المترجم
     *
     * @throws \RuntimeException عند فشل الترجمة
     */
    public function translate(string $text, string $target, ?string $source = null): string;
}