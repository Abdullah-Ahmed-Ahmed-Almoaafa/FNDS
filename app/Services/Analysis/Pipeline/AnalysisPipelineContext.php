<?php

namespace App\Services\Analysis\Pipeline;

class AnalysisPipelineContext
{
    public function __construct(
        public readonly string $rawText,
        public string $contentHash = '',
        public string $normalizedText = '',
        public string $language = 'unknown',
        public float $languageConfidence = 0.0,
        public array $keywords = [],
        public string $searchQuery = '',
        public array $allArticles = [],
        public array $uniqueArticles = [],
        public int $supportingCount = 0,
        public int $contradictingCount = 0,
        public int $neutralCount = 0,
        public array $classificationMap = [],
        public array $scoreResult = [],
        public array $mergedStatus = [],
        public array $apisUsed = [],
        public bool $wasCached = false,
    ) {}
}