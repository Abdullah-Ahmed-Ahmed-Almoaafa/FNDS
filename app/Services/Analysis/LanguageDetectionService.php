<?php

namespace App\Services\Analysis;


class LanguageDetectionService
{

    private const ARABIC_PATTERN = '/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u';
    
    private const ENGLISH_PATTERN = '/[a-zA-Z]/';


    private const DOMINANCE_THRESHOLD = 0.70;

    /**
     * 
     * @param string $text 
     * @return array{language: string, confidence: float}
     * 
     */
    public function detect(string $text): array
    {
        $arabicCount = preg_match_all(self::ARABIC_PATTERN, $text);
        $englishCount = preg_match_all(self::ENGLISH_PATTERN, $text);
        
        $totalLetters = $arabicCount + $englishCount;

        if ($totalLetters === 0) {
            return [
                'language' => 'unknown',
                'confidence' => 0.0,
            ];
        }

        $arabicRatio = $arabicCount / $totalLetters;
        $englishRatio = $englishCount / $totalLetters;

        if ($arabicRatio >= self::DOMINANCE_THRESHOLD) {
            return [
                'language' => 'ar',
                'confidence' => round($arabicRatio, 2),
            ];
        }

        if ($englishRatio >= self::DOMINANCE_THRESHOLD) {
            return [
                'language' => 'en',
                'confidence' => round($englishRatio, 2),
            ];
        }

        $dominantLang = $arabicRatio >= $englishRatio ? 'mixed' : 'mixed';
        $confidence = round(max($arabicRatio, $englishRatio), 2);

        return [
            'language' => $dominantLang,
            'confidence' => $confidence,
        ];
    }


    public function hasArabicContent(string $text): bool
    {
        return preg_match(self::ARABIC_PATTERN, $text) > 0;
    }


    public function hasEnglishContent(string $text): bool
    {
        return preg_match(self::ENGLISH_PATTERN, $text) > 0;
    }
}