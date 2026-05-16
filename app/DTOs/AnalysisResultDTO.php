<?php

namespace App\DTOs;

readonly class AnalysisResultDTO
{
    public function __construct(
        public string $status,
        public float $confidence,
        public string $language,
        public float $languageConfidence,
        public array $keywords,
        public string $normalizedText,
        public int $sourcesCount,
        public int $supportingCount,
        public int $contradictingCount,
        public int $neutralCount,
        public array $sources,
        public array $apisUsed,
        public bool $wasCached,
        public string $contentHash,
        public ?string $reason = null,
        public readonly array $classificationMap = [],
        public ?string $action = null,
        public ?string $actionMessage = null,
    ) {}

    public static function inconclusive(string $contentHash): self
    {
        return new self(
            status: 'غير مؤكد',
            confidence: 0.0,
            language: 'unknown',
            languageConfidence: 0.0,
            keywords: [],
            normalizedText: '',
            sourcesCount: 0,
            supportingCount: 0,
            contradictingCount: 0,
            neutralCount: 0,
            sources: [],
            apisUsed: [],
            wasCached: false,
            contentHash: $contentHash,
            reason: '',
            action: 'wait',
            actionMessage: 'البيانات المتاحة حالياً غير كافية لإصدار حكم دقيق.'
        );
    }


    public static function error(string $errorMessage, string $contentHash): self
    {
        return new self(
            status: 'خطأ في التحليل',
            confidence: 0.0,
            language: 'unknown',
            languageConfidence: 0.0,
            keywords: [],
            normalizedText: '',
            sourcesCount: 0,
            supportingCount: 0,
            contradictingCount: 0,
            neutralCount: 0,
            sources: [],
            apisUsed: [],
            wasCached: false,
            contentHash: $contentHash,
            reason: $errorMessage,
            action: 'error'
        );
    }
}