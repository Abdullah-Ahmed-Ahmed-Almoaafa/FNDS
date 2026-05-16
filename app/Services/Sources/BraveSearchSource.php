<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class BraveSearchSource implements NewsSourceInterface
{
    private const TIMEOUT = 10;
    private const ENDPOINT = 'https://api.search.brave.com/res/v1/web/search';

    public function search(string $query, string $language, int $limit = 5): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Accept-Encoding' => 'gzip',
                    'X-Subscription-Token' => $this->getApiKey(),
                ])
                ->get(self::ENDPOINT, [
                    'q' => $query,
                    'count' => min($limit, 20),
                    'search_lang' => $language === 'ar' ? 'ar' : 'en',
                    'country' => $language === 'ar' ? 'SA' : 'US',
                    'extra_snippets' => 'true',
                ]);

            if (!$response->successful()) {
                Log::warning("Brave Search API error: {$response->status()} - {$response->body()}");
                return [];
            }

            $data = $response->json();
            $results = $data['web']['results'] ?? [];

            return array_map(fn($item) => $this->mapToDto($item), $results);

        } catch (\Throwable $e) {
            Log::error("Brave Search Exception: {$e->getMessage()}");
            return [];
        }
    }

    public function getName(): string { return 'Brave Search'; }
    public function getApiKey(): string { return config('services.brave_search.key') ?? ''; }
    public function isAvailable(): bool { return !empty($this->getApiKey()); }
    public function getPriority(): int { return 4; }
    private function mapToDto(array $item): NewsArticleDTO
    {
        $url = $item['url'] ?? '';
        return new NewsArticleDTO(
            title: $item['title'] ?? 'بدون عنوان',
            snippet: $item['description'] ?? '',
            url: $url,
            sourceName: 'Brave Search',
            sourceDomain: NewsArticleDTO::extractDomain($url),
            sourceApi: 'brave_search',
            imageUrl: $item['thumbnail']['src'] ?? null,
            publishedAt: null,
            reliabilityScore: 0.70,
        );
    }
}