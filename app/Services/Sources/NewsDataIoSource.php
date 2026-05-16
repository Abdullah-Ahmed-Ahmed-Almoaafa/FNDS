<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class NewsDataIoSource implements NewsSourceInterface
{
    private const TIMEOUT = 10;
    private const ENDPOINT = 'https://newsdata.io/api/1/latest';

    public function search(string $query, string $language, int $limit = 5): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->get(self::ENDPOINT, [
                    'apikey' => $this->getApiKey(),
                    'q' => $query,
                    'language' => $language === 'ar' ? 'ar' : 'en',
                    'size' => min($limit, 10),
                ]);

            if (!$response->successful()) {
                Log::warning("NewsData.io API error: {$response->status()} - {$response->body()}");
                return [];
            }

            $data = $response->json();
            $articles = $data['results'] ?? [];

            return array_map(fn($item) => $this->mapToDto($item), $articles);

        } catch (\Throwable $e) {
            Log::error("NewsData.io Exception: {$e->getMessage()}");
            return [];
        }
    }

    public function getName(): string { return 'NewsData.io'; }
    public function getApiKey(): string { return config('services.newsdataio.key') ?? ''; }
    public function isAvailable(): bool { return !empty($this->getApiKey()); }
    public function getPriority(): int { return 6; }

    private function mapToDto(array $item): NewsArticleDTO
    {
        $url = $item['link'] ?? '';
        return new NewsArticleDTO(
            title: $item['title'] ?? 'بدون عنوان',
            snippet: $item['description'] ?? ($item['content'] ?? ''),
            url: $url,
            sourceName: $item['source_name'] ?? ' reality',
            sourceDomain: NewsArticleDTO::extractDomain($url),
            sourceApi: 'newsdataio',
            imageUrl: $item['image_url'] ?? null,
            publishedAt: isset($item['pubDate']) ? new \DateTime($item['pubDate']) : null,
            reliabilityScore: 0.75,
        );
    }
}