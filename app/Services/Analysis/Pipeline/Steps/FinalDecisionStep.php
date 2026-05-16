<?php

namespace App\Services\Analysis\Pipeline\Steps;

use App\DTOs\AnalysisResultDTO;
use App\Services\Analysis\Pipeline\AnalysisPipelineContext;
use App\Services\Analysis\Pipeline\Contracts\AnalysisStepInterface;

class FinalDecisionStep implements AnalysisStepInterface
{
    public function handle(AnalysisPipelineContext $context, \Closure $next): AnalysisPipelineContext
    {
        // لا شيء عملي، فقط ستُستخدم في النهاية لبناء الـ DTO
        return $next($context);
    }

    /**
     * بناء الـ DTO من السياق.
     */
    public function toDTO(AnalysisPipelineContext $context, int $processingTimeMs): AnalysisResultDTO
    {
        $merged = $context->mergedStatus;

        return new AnalysisResultDTO(
            status: $merged['status'] ?? $context->scoreResult['status'] ?? 'غير مؤكد',
            confidence: $merged['confidence'] ?? $context->scoreResult['confidence'] ?? 0,
            language: $context->language,
            languageConfidence: $context->languageConfidence,
            keywords: $context->keywords,
            normalizedText: $context->normalizedText,
            sourcesCount: count($context->uniqueArticles),
            supportingCount: $context->supportingCount,
            contradictingCount: $context->contradictingCount,
            neutralCount: $context->neutralCount,
            sources: $context->uniqueArticles,
            apisUsed: $context->apisUsed,
            wasCached: $context->wasCached,
            contentHash: $context->contentHash,
            reason: $merged['reason'] ?? $context->scoreResult['reason'] ?? '',
            classificationMap: $context->classificationMap,
            action: $context->scoreResult['action'] ?? null,
            actionMessage: $merged['action_message'] ?? null,
        );
    }
}