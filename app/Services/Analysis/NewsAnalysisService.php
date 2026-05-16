<?php

namespace App\Services\Analysis;

use App\DTOs\AnalysisResultDTO;
use App\Services\Analysis\Pipeline\AnalysisPipeline;
use App\Services\Analysis\Pipeline\Steps\FinalDecisionStep;

class NewsAnalysisService
{
    public function __construct(
        private readonly AnalysisPipeline $pipeline,
        private readonly FinalDecisionStep $finalStep,
    ) {}

    public function analyze(string $rawText): AnalysisResultDTO
    {
        $start = microtime(true);

        // تشغيل الـ Pipeline
        $context = $this->pipeline->process($rawText);

        $processingTime = (int) ((microtime(true) - $start) * 1000);

        // تحويل السياق إلى DTO نهائي
        return $this->finalStep->toDTO($context, $processingTime);
    }
}