<?php

namespace App\Services\Translation;

use App\Services\Translation\Contracts\TranslatorInterface;

/**
 * مترجم بسيط يستخدم مصفوفة محددة مسبقاً. مفيد للاختبارات.
 */
class ArrayTranslator implements TranslatorInterface
{
    private array $dictionary;

    public function __construct(array $dictionary = [])
    {
        $this->dictionary = $dictionary;
    }

    public function translate(string $text, string $target, ?string $source = null): string
    {
        return $this->dictionary[$text] ?? $text;
    }
}