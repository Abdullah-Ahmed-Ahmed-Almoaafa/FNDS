<?php

namespace App\Services\Translation;

use App\Services\Translation\Contracts\TranslatorInterface;
use Stichoza\GoogleTranslate\GoogleTranslate;

class GoogleTranslateAdapter implements TranslatorInterface
{
    /**
     * ترجمة النص باستخدام Google Translate.
     *
     * @throws \RuntimeException
     */
    public function translate(string $text, string $target, ?string $source = null): string
    {
        try {
            $tr = new GoogleTranslate($target);
            if ($source) {
                $tr->setSource($source);
            }
            return $tr->translate($text);
        } catch (\Throwable $e) {
            throw new \RuntimeException("Google Translate فشل: " . $e->getMessage(), 0, $e);
        }
    }
}