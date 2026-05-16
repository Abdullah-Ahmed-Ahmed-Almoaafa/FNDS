<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NewsApiSource implements NewsSourceInterface
{
    private const TIMEOUT = 10;

    public function search(string $query, string $language, int $limit = 5): array
    {
        if (!$this->isAvailable() || $language === 'ar') {
            return [];
        }

        $endpoint = 'https://newsapi.org/v2/everything';

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->get($endpoint, [
                    'q' => $query,
                    'language' => 'en',
                    'sortBy' => 'relevancy',
                    'pageSize' => $limit,
                    'apiKey' => $this->getApiKey(),
                ]);

            if (!$response->successful()) {
                Log::warning("NewsAPI error: {$response->status()}");
                return [];
            }

            $data = $response->json();
            $articles = $data['articles'] ?? [];

            return array_filter(array_map(
                fn($article) => $this->mapToDto($article),
                $articles
            ));

        } catch (\Throwable $e) {
            Log::error("NewsAPI Exception: {$e->getMessage()}");
            return [];
        }
    }

    public function getName(): string { return 'NewsAPI'; }
    public function getApiKey(): string { return config('services.newsapi.key') ?? ''; }
    public function isAvailable(): bool { return !empty($this->getApiKey()); }
    public function getPriority(): int { return 20; }

    private function mapToDto(array $article): NewsArticleDTO
    {
        $url = $article['url'] ?? '';
        
        return new NewsArticleDTO(
            title: $article['title'] ?? 'No Title',
            snippet: $article['description'] ?? '',
            url: $url,
            sourceName: $article['source']['name'] ?? 'NewsAPI',
            sourceDomain: NewsArticleDTO::extractDomain($url),
            sourceApi: 'newsapi',
            imageUrl: $article['urlToImage'] ?? null,
            publishedAt: isset($article['publishedAt']) 
                ? new \DateTime($article['publishedAt']) 
                : null,
            reliabilityScore: 0.80,
        );
    }
}