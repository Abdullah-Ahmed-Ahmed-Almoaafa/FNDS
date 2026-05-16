<?php

namespace App\Services\Analysis\Pipeline\Steps;

use App\Services\Analysis\Pipeline\AnalysisPipelineContext;
use App\Services\Analysis\Pipeline\Contracts\AnalysisStepInterface;
use App\Services\Analysis\AIAnalysisCacheService;
use App\Services\Analysis\GeminiAnalysisService;
use App\Services\Analysis\GroqAnalysisService;
use Illuminate\Support\Facades\Log;

class AIAugmentStep implements AnalysisStepInterface
{
    public function __construct(
        private readonly GeminiAnalysisService $gemini,
        private readonly GroqAnalysisService $groq,
        private readonly AIAnalysisCacheService $cache,
    ) {}

    public function handle(AnalysisPipelineContext $context, \Closure $next): AnalysisPipelineContext
    {
        $finalStatus = $context->scoreResult['status'] ?? 'غير مؤكد';
        $finalConfidence = $context->scoreResult['confidence'] ?? 0;
        $finalReason = $context->scoreResult['reason'] ?? '';
        $actionMsg = $context->scoreResult['action_message'] ?? null;
        $wasCached = false;

        // ✅ تحليل المصادر AI (Groq أولاً)
        if (!empty($context->uniqueArticles)) {
            $ai = $this->cache->get($context->contentHash, 'sources_analysis');
            if (!$ai) {
                $sourcesForAI = [];
                foreach ($context->uniqueArticles as $article) {
                    $sourcesForAI[] = [
                        'title' => $article->title,
                        'classification' => $context->classificationMap[$article->url] ?? 'neutral',
                    ];
                }
                $ai = $this->groq->analyze($context->rawText, $sourcesForAI);
                $api = 'Groq AI';
                if (!$ai || empty($ai['reason'])) {
                    $ai = $this->gemini->analyze($context->rawText, $sourcesForAI);
                    $api = 'Gemini AI';
                }
                if ($ai && !empty($ai['reason'])) {
                    $ai['api_used'] = $api;
                    $this->cache->put($context->contentHash, 'sources_analysis', $ai);
                }
            } else {
                $wasCached = true;
            }

            if ($ai && !empty($ai['reason'])) {
                $context->apisUsed[] = $ai['api_used'] ?? 'AI';
                $finalStatus = $ai['status'] ?? $finalStatus;
                $finalConfidence = $ai['confidence'] ?? $finalConfidence;
                $finalReason = $ai['reason'];
                $actionMsg = $ai['action_message'] ?? $actionMsg;
            }
        }

        // ✅ تحليل ذاتي إذا كانت الثقة منخفضة (حتى لو توجد مصادر)
        // عتبة 0.6 تعني أننا نطلب deep analysis لأي نتيجة أقل من "متوسط"
        if ($finalConfidence < 0.6) {
            Log::info("Pipeline: تحليل ذاتي بالمعرفة العامة (ثقة منخفضة: {$finalConfidence})");
            $deep = $this->cache->get($context->contentHash, 'deep_analysis');
            if (!$deep) {
                $deep = $this->groq->deepAnalyze($context->rawText);
                $api = 'Groq AI (Self)';
                if (!$deep || empty($deep['reason'])) {
                    $deep = $this->gemini->deepAnalyze($context->rawText);
                    $api = 'Gemini AI (Self)';
                }
                if ($deep && !empty($deep['reason'])) {
                    $deep['api_used'] = $api;
                    $this->cache->put($context->contentHash, 'deep_analysis', $deep);
                }
            } else {
                $wasCached = true;
            }

            if ($deep && !empty($deep['reason'])) {
                $context->apisUsed[] = $deep['api_used'] ?? 'AI (Self)';
                $finalStatus = $deep['status'] ?? $finalStatus;
                $finalConfidence = $deep['confidence'] ?? $finalConfidence;
                $finalReason = $deep['reason'];
                $actionMsg = $deep['action_message'] ?? $actionMsg;
            }
        }

        $context->mergedStatus = [
            'status' => $finalStatus,
            'confidence' => $finalConfidence,
            'reason' => $finalReason,
            'action_message' => $actionMsg,
        ];
        $context->wasCached = $wasCached;

        return $next($context);
    }
}