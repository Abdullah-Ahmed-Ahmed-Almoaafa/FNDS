<?php

namespace App\Providers;

use App\Services\Sources\TheNewsApiSource;
use App\Services\Sources\GoogleFactCheckSource;
use App\Services\Sources\WebSearchFallbackSource;
use App\Services\Analysis\NewsAnalysisService;
use App\Services\Analysis\TextNormalizationService;
use App\Services\Analysis\LanguageDetectionService;
use App\Services\Analysis\KeywordExtractionService;
use App\Services\Analysis\SearchQueryBuilderService;
use App\Services\Analysis\ScoringService;
use App\Services\Analysis\GeminiAnalysisService;
use App\Services\Analysis\GroqAnalysisService;
use App\Services\ChatService;
use App\Services\MessageService;
use App\Repositories\ChatRepository;
use App\Repositories\MessageRepository;
use App\Services\Translation\Contracts\TranslatorInterface;
use App\Services\Translation\GoogleTranslateAdapter;
use Illuminate\Support\ServiceProvider;
use App\Services\Sources\AlJazeeraRssSource;
use App\Services\Sources\BbcArabicRssSource;
use App\Services\Sources\France24RssSource;
use App\Services\Sources\SkyNewsArabiaRssSource;
use App\Services\Analysis\WeightsCalculator;
use App\Services\Analysis\AIAnalysisCacheService;
use App\Services\Analysis\Pipeline\AnalysisPipeline;
use App\Services\Analysis\Pipeline\Steps\InitialProcessingStep;
use App\Services\Analysis\Pipeline\Steps\GatherSourcesStep;
use App\Services\Analysis\Pipeline\Steps\EvaluateSourcesStep;
use App\Services\Analysis\Pipeline\Steps\ClassifyAndScoreStep;
use App\Services\Analysis\Pipeline\Steps\AIAugmentStep;
use App\Services\Analysis\Pipeline\Steps\FinalDecisionStep;
use App\Services\Sources\NewsApiSource;
use App\Services\Sources\MediaStackSource;

class FndsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // الربط بين واجهة الترجمة والتنفيذ
        $this->app->bind(TranslatorInterface::class, GoogleTranslateAdapter::class);

        // Repositories
        $this->app->singleton(ChatRepository::class);
        $this->app->singleton(MessageRepository::class);

        // Services (Core)
        $this->app->singleton(ChatService::class);
        $this->app->singleton(MessageService::class);
        $this->app->singleton(TextNormalizationService::class);
        $this->app->singleton(LanguageDetectionService::class);
        $this->app->singleton(KeywordExtractionService::class);
        $this->app->singleton(SearchQueryBuilderService::class);
        $this->app->singleton(ScoringService::class);
        $this->app->singleton(WeightsCalculator::class);
        $this->app->singleton(GeminiAnalysisService::class);
        $this->app->singleton(GroqAnalysisService::class);

        // AI Cache
        $this->app->singleton(AIAnalysisCacheService::class);

        // Pipeline Steps
        $this->app->singleton(InitialProcessingStep::class);
        $this->app->singleton(GatherSourcesStep::class);
        $this->app->singleton(EvaluateSourcesStep::class);
        $this->app->singleton(ClassifyAndScoreStep::class);
        $this->app->singleton(AIAugmentStep::class);
        $this->app->singleton(FinalDecisionStep::class);

        // Pipeline itself (Injects all steps)
        $this->app->singleton(AnalysisPipeline::class, function ($app) {
            return new AnalysisPipeline([
                $app->make(InitialProcessingStep::class),
                $app->make(GatherSourcesStep::class),
                $app->make(EvaluateSourcesStep::class),
                $app->make(ClassifyAndScoreStep::class),
                $app->make(AIAugmentStep::class),
                $app->make(FinalDecisionStep::class),
            ]);
        });

        // The orchestrator (now uses Pipeline)
        $this->app->singleton(NewsAnalysisService::class);

        // News Sources
        $this->app->singleton(WebSearchFallbackSource::class);
        $this->app->singleton(NewsApiSource::class);
        $this->app->singleton(MediaStackSource::class);

        $this->app->singleton(\App\Services\Analysis\LocalModelService::class);

        // ربط قائمة المصادر الاخبارية (يمكن استخدامها عبر app('news.sources'))
        $this->app->bind('news.sources', function ($app) {
            return [
                $app->make(GoogleFactCheckSource::class),
                $app->make(TheNewsApiSource::class),
                $app->make(NewsApiSource::class),
                $app->make(MediaStackSource::class),
                $app->make(AlJazeeraRssSource::class),
                $app->make(BbcArabicRssSource::class),
                $app->make(France24RssSource::class),
                $app->make(SkyNewsArabiaRssSource::class),
                $app->make(WebSearchFallbackSource::class),
            ];
        });

        // تسجيل كل مصدر كـ Singleton ليكون جاهزاً للحقن
        foreach ([
            GoogleFactCheckSource::class,
            TheNewsApiSource::class,
            NewsApiSource::class,
            MediaStackSource::class,
            AlJazeeraRssSource::class,
            BbcArabicRssSource::class,
            France24RssSource::class,
            SkyNewsArabiaRssSource::class,
            WebSearchFallbackSource::class,
        ] as $source) {
            $this->app->singleton($source);
        }
    }

    public function boot(): void
    {
        //
    }
}