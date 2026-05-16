<?php

namespace App\Services\Analysis\Pipeline\Steps;

use App\Services\Analysis\Pipeline\AnalysisPipelineContext;
use App\Services\Analysis\Pipeline\Contracts\AnalysisStepInterface;
use App\Services\Analysis\AIAnalysisCacheService;
use App\Services\Analysis\GeminiAnalysisService;
use App\Services\Analysis\GroqAnalysisService;
use App\Services\Sources\GoogleFactCheckSource;
use App\Services\Sources\TheNewsApiSource;
use App\Services\Translation\Contracts\TranslatorInterface;
use App\Services\Analysis\KeywordExtractionService;
use Illuminate\Support\Facades\Log;

class EvaluateSourcesStep implements AnalysisStepInterface
{
    public function __construct(
        private readonly GeminiAnalysisService $gemini,
        private readonly GroqAnalysisService $groq,
        private readonly AIAnalysisCacheService $cache,
        private readonly TranslatorInterface $translator,
        private readonly KeywordExtractionService $keywordService,
    ) {}

    public function handle(AnalysisPipelineContext $context, \Closure $next): AnalysisPipelineContext
    {
        if (empty($context->uniqueArticles)) {
            return $next($context);
        }

        $sourcesForAI = [];
        foreach ($context->uniqueArticles as $article) {
            $sourcesForAI[] = ['title' => $article->title, 'classification' => 'neutral'];
        }

        // ✅ عكس الأولوية: Groq أولاً لأنه أسرع وأكثر استقراراً
        $adequacy = $this->groq->evaluateSourcesAdequacy($context->rawText, $sourcesForAI);
        if (!$adequacy) {
            $adequacy = $this->gemini->evaluateSourcesAdequacy($context->rawText, $sourcesForAI);
        }

        if ($adequacy && !$adequacy['adequate'] && !empty($adequacy['suggested_keywords'])) {
            Log::info("Pipeline: المصادر غير كافية، إعادة البحث بالكلمات: " . implode(', ', $adequacy['suggested_keywords']));
            
            // ✅ تنفيذ إعادة البحث بالكلمات الجديدة
            $newQuery = implode(' ', $adequacy['suggested_keywords']);
            $additionalArticles = $this->fetchAdditionalArticles($newQuery, $context->language, $context->normalizedText);
            
            if (!empty($additionalArticles)) {
                $context->allArticles = array_merge($context->allArticles, $additionalArticles);
                $context->uniqueArticles = $this->deduplicateArticles($context->allArticles);
                Log::info("Pipeline: تم إضافة " . count($additionalArticles) . " مقالة جديدة من إعادة البحث");
            }
        }

        return $next($context);
    }

    /**
     * جلب مقالات إضافية باستخدام استعلام جديد.
     */
    private function fetchAdditionalArticles(string $query, string $language, string $normalizedText): array
    {
        $allArticles = [];
        $isArabic = $language === 'ar';
        $tnSource = app(TheNewsApiSource::class);
        $gfSource = app(GoogleFactCheckSource::class);

        if ($isArabic && $tnSource->isAvailable()) {
            $articles = $tnSource->search($query, 'ar', 5);
            if (!empty($articles)) {
                $allArticles = array_merge($allArticles, $articles);
            } else {
                // محاولة Google Fact Check
                try {
                    $gfArticles = $gfSource->search($query, 'ar', 5);
                    if (!empty($gfArticles)) $allArticles = array_merge($allArticles, $gfArticles);
                } catch (\Throwable $e) {}
            }
        }

        // إذا لم نجد نتائج عربية، نترجم إلى الإنجليزية
        if ($isArabic && empty($allArticles)) {
            try {
                $translated = $this->translator->translate($query, 'en');
                $articles = $tnSource->search($translated, 'en', 5);
                if (!empty($articles)) $allArticles = array_merge($allArticles, $articles);
            } catch (\Throwable $e) {}
        }

        if (!$isArabic && $tnSource->isAvailable()) {
            $articles = $tnSource->search($query, 'en', 5);
            if (!empty($articles)) $allArticles = array_merge($allArticles, $articles);
        }

        return $allArticles;
    }

    private function deduplicateArticles(array $articles): array
    {
        $unique = [];
        $seenUrls = [];
        $seenTitles = [];
        foreach ($articles as $article) {
            $normUrl = rtrim(parse_url($article->url, PHP_URL_PATH), '/');
            $normTitle = trim(preg_replace('/\s+/', ' ', strip_tags($article->title)));
            $titleHash = mb_substr($normTitle, 0, 50);
            if (!isset($seenUrls[$normUrl]) && !isset($seenTitles[$titleHash])) {
                $seenUrls[$normUrl] = true;
                $seenTitles[$titleHash] = true;
                $unique[] = $article;
            }
        }
        return $unique;
    }
}