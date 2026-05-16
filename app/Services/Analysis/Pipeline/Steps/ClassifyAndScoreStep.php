<?php

namespace App\Services\Analysis\Pipeline\Steps;

use App\Services\Analysis\Pipeline\AnalysisPipelineContext;
use App\Services\Analysis\Pipeline\Contracts\AnalysisStepInterface;
use App\Services\Analysis\ScoringService;

class ClassifyAndScoreStep implements AnalysisStepInterface
{
    public function __construct(
        private readonly ScoringService $scoring,
    ) {}

    public function handle(AnalysisPipelineContext $context, \Closure $next): AnalysisPipelineContext
    {
        $classification = $this->scoring->classifySources($context->uniqueArticles, $context->language);
        $context->supportingCount = $classification['supporting'];
        $context->contradictingCount = $classification['contradicting'];
        $context->neutralCount = $classification['neutral'];
        $context->classificationMap = $classification['map'];

        $negatingNames = [];
        $articlesByUrl = collect($context->uniqueArticles)->keyBy('url');
        foreach ($classification['map'] as $url => $c) {
            if ($c === 'contradicting' && isset($articlesByUrl[$url])) {
                $negatingNames[] = $articlesByUrl[$url]->sourceName;
            }
        }

        $context->scoreResult = $this->scoring->calculate(
            $context->uniqueArticles,
            $classification['supporting'],
            $classification['contradicting'],
            $context->keywords,
            $negatingNames
        );

        $context->apisUsed = ['Google Fact Check', 'TheNewsAPI'];

        return $next($context);
    }
}