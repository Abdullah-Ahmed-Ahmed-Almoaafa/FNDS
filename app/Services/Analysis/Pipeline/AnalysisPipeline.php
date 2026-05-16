<?php

namespace App\Services\Analysis\Pipeline;

use App\Services\Analysis\Pipeline\Contracts\AnalysisStepInterface;
use Illuminate\Pipeline\Pipeline;

class AnalysisPipeline
{
    /**
     * @param AnalysisStepInterface[] $steps
     */
    public function __construct(
        private readonly array $steps
    ) {}

    public function process(string $rawText): AnalysisPipelineContext
    {
        $context = new AnalysisPipelineContext(rawText: $rawText);

        return app(Pipeline::class)
            ->send($context)
            ->through($this->steps)
            ->then(fn(AnalysisPipelineContext $ctx) => $ctx);
    }
}