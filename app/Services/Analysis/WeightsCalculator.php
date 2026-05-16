<?php

namespace App\Services\Analysis;

class WeightsCalculator
{
    // الأوزان الأساسية
    private const BASE_WEIGHT_SOURCES_COUNT = 0.25;
    private const BASE_WEIGHT_RELIABILITY    = 0.35;
    private const BASE_WEIGHT_TEXT_MATCH    = 0.25;
    private const BASE_WEIGHT_STANCE        = 0.15;

    /**
     * حساب الأوزان النهائية المعدّلة والمُطبَّعة.
     *
     * @param float $avgSimilarity متوسط تشابه النصوص
     * @param float $avgReliabilityScore متوسط موثوقية المصادر
     * @return array<string, float> الأوزان النهائية (مجموعها 1)
     */
    public function calculateWeights(float $avgSimilarity, float $avgReliabilityScore): array
    {
        $weightSourcesCount = self::BASE_WEIGHT_SOURCES_COUNT;
        $weightReliability  = self::BASE_WEIGHT_RELIABILITY;
        $weightTextMatch    = self::BASE_WEIGHT_TEXT_MATCH;
        $weightStance       = self::BASE_WEIGHT_STANCE;

        // إذا التشابه النصي ضعيف جداً نزيد وزن تطابق النص
        if ($avgSimilarity < 0.15) {
            $weightTextMatch *= 1.5;
        }

        // إذا المصادر موثوقة جداً نزيد وزن الموثوقية
        if ($avgReliabilityScore > 0.8) {
            $weightReliability *= 1.2;
        }

        // تطبيع الأوزان لتجعل مجموعها 1.0
        $totalRaw = $weightSourcesCount + $weightReliability + $weightTextMatch + $weightStance;

        return [
            'sources_count' => $weightSourcesCount / $totalRaw,
            'reliability'   => $weightReliability / $totalRaw,
            'text_match'    => $weightTextMatch / $totalRaw,
            'stance'        => $weightStance / $totalRaw,
        ];
    }
}