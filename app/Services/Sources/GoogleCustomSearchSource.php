<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class GoogleCustomSearchSource implements NewsSourceInterface
{
    private const TIMEOUT = 10;

    public function search(string $query, string $language, int $limit = 5): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        $apiKey = config('services.google_search.api_key');
        $cx = config('services.google_search.cx');

        if (!$apiKey || !$cx) {
            return [];
        }

        $siteFilter = 'aljazeera.net OR bbc.com/arabic OR france24.com/ar OR arabic.cnn.com OR skynewsarabia.com';
        $fullQuery = "$query ($siteFilter)";

        try {
            $response = Http::timeout(self::TIMEOUT)->get('https://www.googleapis.com/customsearch/v1', [
                'key' => $apiKey,
                'cx' => $cx,
                'q' => $fullQuery,
                'num' => $limit,
                'lr' => $language === 'ar' ? 'lang_ar' : 'lang_en',
                'safe' => 'off',
            ]);

            if (!$response->successful()) {
                Log::warning("Google Custom Search error: {$response->status()}");
                return [];
            }

            $items = $response->json('items', []);

            return array_map(fn($item) => $this->mapToDto($item, $language), $items);

        } catch (\Throwable $e) {
            Log::error("Google Custom Search Exception: {$e->getMessage()}");
            return [];
        }
    }

    public function getName(): string { return 'Google Search'; }
    public function getApiKey(): string { return 'google_search'; }
    public function isAvailable(): bool
    {
        return !empty(config('services.google_search.api_key'))
            && !empty(config('services.google_search.cx'));
    }
    public function getPriority(): int { return 2; }

    private function mapToDto(array $item, string $language): NewsArticleDTO
    {
        $url = $item['link'] ?? '';
        return new NewsArticleDTO(
            title: $item['title'] ?? 'No Title',
            snippet: $item['snippet'] ?? '',
            url: $url,
            sourceName: $item['displayLink'] ?? 'Google',
            sourceDomain: NewsArticleDTO::extractDomain($url),
            sourceApi: 'google_search',
            imageUrl: $item['pagemap']['cse_image'][0]['src'] ?? null,
            publishedAt: null,
            reliabilityScore: 0.65,
        );
    }
}