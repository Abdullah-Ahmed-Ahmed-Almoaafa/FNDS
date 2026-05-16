<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebSearchFallbackSource implements NewsSourceInterface
{
    private const TIMEOUT = 20;

    public function search(string $query, string $language, int $limit = 5): array
    {
        $articles = [];

        try {
            $apiKey = config('services.thenewsapi.key');
            if ($apiKey) {
                $response = Http::timeout(self::TIMEOUT)->get('https://api.thenewsapi.com/v1/news/all', [
                    'api_token' => $apiKey,
                    'search' => $query,
                    'language' => $language === 'ar' ? 'ar' : 'en',
                    'limit' => $limit,
                ]);

                if ($response->successful()) {
                    foreach ($response->json('data', []) as $item) {
                        $url = $item['url'] ?? '';
                        $articles[] = new NewsArticleDTO(
                            title: $item['title'] ?? '',
                            snippet: $item['description'] ?? ($item['snippet'] ?? ''),
                            url: $url,
                            sourceName: $item['source'] ?? 'TheNewsAPI',
                            sourceDomain: NewsArticleDTO::extractDomain($url),
                            sourceApi: 'thenewsapi_fallback',
                            imageUrl: $item['image_url'] ?? null,
                            publishedAt: isset($item['published_at']) ? new \DateTime($item['published_at']) : null,
                            reliabilityScore: 0.85,
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Fallback TheNewsAPI فشل: {$e->getMessage()}");
        }

        return $articles;
    }

    public function getName(): string { return 'Web Search Fallback'; }
    public function getApiKey(): string { return 'fallback'; }
    public function isAvailable(): bool { return true; }
    public function getPriority(): int { return 99; }
}