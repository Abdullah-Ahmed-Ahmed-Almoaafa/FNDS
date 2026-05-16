<?php

namespace App\Services\Analysis\Pipeline\Steps;

use App\Models\Analysis;
use App\Services\Analysis\Pipeline\AnalysisPipelineContext;
use App\Services\Analysis\Pipeline\Contracts\AnalysisStepInterface;
use App\Services\Analysis\TextNormalizationService;
use App\Services\Analysis\LanguageDetectionService;
use App\Services\Analysis\KeywordExtractionService;
use App\Services\Analysis\SearchQueryBuilderService;

class InitialProcessingStep implements AnalysisStepInterface
{
    public function __construct(
        private readonly TextNormalizationService $normalizer,
        private readonly LanguageDetectionService $languageDetector,
        private readonly KeywordExtractionService $keywordExtractor,
        private readonly SearchQueryBuilderService $queryBuilder,
    ) {}

    public function handle(AnalysisPipelineContext $context, \Closure $next): AnalysisPipelineContext
    {
        $context->contentHash = Analysis::generateContentHash($context->rawText);
        $context->normalizedText = $this->normalizer->normalize($context->rawText);
        
        $langData = $this->languageDetector->detect($context->normalizedText);
        $context->language = $langData['language'];
        $context->languageConfidence = $langData['confidence'];
        
        $context->keywords = $this->keywordExtractor->extract($context->normalizedText, $context->language);

        if ($context->language === 'ar') {
         $context->searchQuery = $this->queryBuilder->buildArabicSearchQuery($context->normalizedText, 3);
    } else {
            $context->searchQuery = $this->queryBuilder->buildSearchQuery($context->keywords, 5, $context->language)
                ?: mb_substr($context->normalizedText, 0, 100);
        }

        return $next($context);
    }
}