<?php

namespace App\Services\Analysis\Pipeline\Contracts;

use App\Services\Analysis\Pipeline\AnalysisPipelineContext;

interface AnalysisStepInterface
{
    public function handle(AnalysisPipelineContext $context, \Closure $next): AnalysisPipelineContext;
}