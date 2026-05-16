<?php

namespace App\Services\Analysis\Pipeline\Steps;

use App\Services\Analysis\KeywordExtractionService;
use App\Services\Analysis\Pipeline\AnalysisPipelineContext;
use App\Services\Analysis\Pipeline\Contracts\AnalysisStepInterface;
use App\Services\Sources\TheNewsApiSource;
use App\Services\Sources\GoogleFactCheckSource;
use App\Services\Sources\NewsApiSource;
use App\Services\Sources\MediaStackSource;
use App\Services\Translation\Contracts\TranslatorInterface;
use Illuminate\Support\Facades\Log;

class GatherSourcesStep implements AnalysisStepInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly KeywordExtractionService $keywordService,
    ) {}

    public function handle(AnalysisPipelineContext $context, \Closure $next): AnalysisPipelineContext
    {
        $rawArticles = $this->fetchArticles($context);
        $context->allArticles = $rawArticles;
        $context->uniqueArticles = $this->deduplicateArticles($rawArticles);

        return $next($context);
    }

    private function fetchArticles(AnalysisPipelineContext $ctx): array
    {
        $allArticles = [];
        $isArabic = $ctx->language === 'ar';
        $tnSource = app(TheNewsApiSource::class);
        $gfSource = app(GoogleFactCheckSource::class);
        $newsApiSource = app(NewsApiSource::class);
        $mediaStackSource = app(MediaStackSource::class);

        if ($isArabic) {
            // 1. البحث الأولي بالعبارة (TheNewsApi)
            if (!empty($ctx->searchQuery)) {
                $initial = $tnSource->search($ctx->searchQuery, 'ar', 5);
                if (!empty($initial)) {
                    $allArticles = array_merge($allArticles, $initial);
                    Log::info("Pipeline: TheNewsApi (عبارة) جلب " . count($initial) . " مقالة");
                }
            }

            // 2. البحث الاحتياطي كلمة كلمة
            if (count($allArticles) < 2) {
                $arabicArticles = $this->keywordService->tryArabicSearchQueries($ctx->normalizedText, $tnSource);
                if ($arabicArticles !== null) {
                    $allArticles = array_merge($allArticles, $arabicArticles);
                }
            }

            // 3. Google Fact Check
            if (count($allArticles) < 2 && $gfSource->isAvailable()) {
                try {
                    $gfArticles = $gfSource->search($ctx->searchQuery, 'ar', 3);
                    if (!empty($gfArticles)) {
                        $allArticles = array_merge($allArticles, $gfArticles);
                        Log::info("Pipeline: Google Fact Check جلب " . count($gfArticles) . " مقالة");
                    }
                } catch (\Throwable $e) {
                    Log::warning("Pipeline: Google Fact Check فشل: {$e->getMessage()}");
                }
            }

            // 4. الترجمة إلى الإنجليزية واستخدام جميع المصادر الإنجليزية
            if (empty($allArticles)) {
                Log::info("Pipeline: لم نجد نتائج عربية، نترجم إلى الإنجليزية");
                try {
                    $translated = $this->translator->translate($ctx->searchQuery, 'en');

                    // TheNewsApi (إنجليزي)
                    $tnEnglish = $tnSource->search($translated, 'en', 5);
                    if (!empty($tnEnglish)) {
                        $allArticles = array_merge($allArticles, $tnEnglish);
                        Log::info("Pipeline: TheNewsApi (إنجليزي) جلب " . count($tnEnglish) . " مقالة");
                    }

                    // NewsApi (إنجليزي)
                    if ($newsApiSource->isAvailable()) {
                        $newsApiArticles = $newsApiSource->search($translated, 'en', 4);
                        if (!empty($newsApiArticles)) {
                            $allArticles = array_merge($allArticles, $newsApiArticles);
                            Log::info("Pipeline: NewsApi (إنجليزي) جلب " . count($newsApiArticles) . " مقالة");
                        }
                    }

                    // MediaStack (إنجليزي)
                    if ($mediaStackSource->isAvailable()) {
                        $mediaStackArticles = $mediaStackSource->search($translated, 'en', 4);
                        if (!empty($mediaStackArticles)) {
                            $allArticles = array_merge($allArticles, $mediaStackArticles);
                            Log::info("Pipeline: MediaStack (إنجليزي) جلب " . count($mediaStackArticles) . " مقالة");
                        }
                    }
                } catch (\Throwable $e) {
                    Log::error("Pipeline: فشل الترجمة: {$e->getMessage()}");
                }
            }
        }

        // 5. الإنجليزية مباشرة (إذا كان الخبر إنجليزي)
        if (!$isArabic) {
            if ($tnSource->isAvailable()) {
                try {
                    $articles = $tnSource->search($ctx->searchQuery, 'en', 5);
                    $allArticles = array_merge($allArticles, $articles);
                } catch (\Throwable $e) {
                    Log::error("Pipeline: TheNewsAPI فشل: {$e->getMessage()}");
                }
            }

            if ($newsApiSource->isAvailable()) {
                try {
                    $newsApiArticles = $newsApiSource->search($ctx->searchQuery, 'en', 4);
                    if (!empty($newsApiArticles)) {
                        $allArticles = array_merge($allArticles, $newsApiArticles);
                        Log::info("Pipeline: NewsApi (إنجليزي) جلب " . count($newsApiArticles) . " مقالة");
                    }
                } catch (\Throwable $e) {
                    Log::warning("Pipeline: NewsApi فشل: {$e->getMessage()}");
                }
            }

            if ($mediaStackSource->isAvailable()) {
                try {
                    $mediaStackArticles = $mediaStackSource->search($ctx->searchQuery, 'en', 4);
                    if (!empty($mediaStackArticles)) {
                        $allArticles = array_merge($allArticles, $mediaStackArticles);
                        Log::info("Pipeline: MediaStack (إنجليزي) جلب " . count($mediaStackArticles) . " مقالة");
                    }
                } catch (\Throwable $e) {
                    Log::warning("Pipeline: MediaStack فشل: {$e->getMessage()}");
                }
            }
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