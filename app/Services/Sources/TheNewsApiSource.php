<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TheNewsApiSource implements NewsSourceInterface
{
    private const TIMEOUT = 30;

    public function search(string $query, string $language, int $limit = 5): array
    {
        if (!$this->isAvailable()) {
            Log::warning("TheNewsAPI: المفتاح غير متاح");
            return [];
        }

        $lang = $language === 'ar' ? 'ar' : 'en';

        try {
            Log::info("TheNewsAPI: بدء البحث", [
                'query' => $query,
                'lang' => $lang,
                'limit' => $limit
            ]);

            $response = Http::timeout(self::TIMEOUT)
                ->get('https://api.thenewsapi.com/v1/news/all', [
                    'api_token' => $this->getApiKey(),
                    'search' => $query,
                    'language' => $lang,
                    'limit' => $limit,
                ]);

            if (!$response->successful()) {
                Log::warning("TheNewsAPI: فشل الطلب", [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return [];
            }

            $body = $response->json();
            if (!is_array($body) || !isset($body['data'])) {
                Log::warning("TheNewsAPI: الرد لا يحتوي على 'data'", ['body_keys' => is_array($body) ? array_keys($body) : 'not_array']);
                return [];
            }

            $articles = $body['data'];
            Log::info("TheNewsAPI: تم جلب " . count($articles) . " مقالة");

            return array_values(array_filter(array_map(
                fn($article) => $this->mapToDto($article),
                $articles
            )));

        } catch (\Throwable $e) {
            Log::error("TheNewsAPI Exception: {$e->getMessage()}", [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return [];
        }
    }

    public function getName(): string { return 'TheNewsAPI'; }
    public function getApiKey(): string { return config('services.thenewsapi.key') ?? ''; }
    public function isAvailable(): bool { return !empty($this->getApiKey()); }
    public function getPriority(): int { return 6; }

    private function mapToDto(array $article): NewsArticleDTO
    {
        $url = $article['url'] ?? '';

        return new NewsArticleDTO(
            title: $article['title'] ?? 'بدون عنوان',
            snippet: $article['description'] ?? ($article['snippet'] ?? ''),
            url: $url,
            sourceName: $article['source'] ?? 'TheNewsAPI',
            sourceDomain: NewsArticleDTO::extractDomain($url),
            sourceApi: 'thenewsapi',
            imageUrl: $article['image_url'] ?? null,
            publishedAt: isset($article['published_at']) ? new \DateTime($article['published_at']) : null,
            reliabilityScore: 0.85,
        );
    }
}