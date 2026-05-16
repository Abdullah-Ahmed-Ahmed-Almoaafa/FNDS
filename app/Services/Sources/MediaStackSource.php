<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MediaStackSource implements NewsSourceInterface
{
    private const TIMEOUT = 10;

    public function search(string $query, string $language, int $limit = 5): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        $lang = $language === 'ar' ? 'ar' : 'en';
        
        $endpoint = 'https://api.mediastack.com/v1/news';

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->get($endpoint, [
                    'access_key' => $this->getApiKey(),
                    'keywords' => $query,
                    'languages' => $lang,
                    'limit' => $limit,
                    'sort' => 'published_desc',
                ]);

            if (!$response->successful()) {
                Log::warning("MediaStack API error: {$response->status()} - {$response->body()}");
                return [];
            }

            $data = $response->json();
            $articles = $data['data'] ?? [];

            return array_map(
                fn($article) => $this->mapToDto($article),
                $articles
            );

        } catch (\Throwable $e) {
            Log::error("MediaStack Exception: {$e->getMessage()}");
            return [];
        }
    }

    public function getName(): string { return 'MediaStack'; }
    public function getApiKey(): string { return config('services.mediastack.key') ?? ''; }
    public function isAvailable(): bool { return !empty($this->getApiKey()); }
    public function getPriority(): int { return 8; }

    private function mapToDto(array $article): NewsArticleDTO
    {
        $url = $article['url'] ?? '';
        return new NewsArticleDTO(
            title: $article['title'] ?? 'بدون عنوان',
            snippet: $article['description'] ?? '',
            url: $url,
            sourceName: $article['source'] ?? 'News Source',
            sourceDomain: NewsArticleDTO::extractDomain($url),
            sourceApi: 'mediastack',
            imageUrl: $article['image'] ?? null,
            publishedAt: isset($article['published_at']) ? new \DateTime($article['published_at']) : null,
            reliabilityScore: 0.75,
        );
    }
}