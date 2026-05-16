<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class GNewsSource implements NewsSourceInterface
{

    private const TIMEOUT = 10;

public function search(string $query, string $language, int $limit = 5): array
{
    if (!$this->isAvailable()) {
        return [];
    }

    $lang = $language === 'ar' ? 'ar' : 'en';
    $country = $language === 'ar' ? 'sa,eg,ae,qa,kw,bh,om,jo,lb,iq,ye' : null;

    $endpoint = 'https://gnews.io/api/v4/search';
    
    try {
        $params = [
            'q' => $query,
            'lang' => $lang,
            'max' => $limit,
            'apikey' => $this->getApiKey(),
        ];
        if ($country) {
            $params['country'] = $country;
        }

        $response = Http::timeout(self::TIMEOUT)
            ->get($endpoint, $params);

        if (!$response->successful()) {
            Log::warning("GNews API error: {$response->status()} - {$response->body()}");
            return [];
        }

        $data = $response->json();
        $articles = $data['articles'] ?? [];

        return array_map(
            fn($article) => $this->mapToDto($article),
            $articles
        );

    } catch (\Throwable $e) {
        Log::error("GNews API Exception: {$e->getMessage()}");
        return [];
    }
}

    public function getName(): string
    {
        return 'GNews';
    }

    public function getApiKey(): string
    {
        return config('services.gnews.key') ?? '';
    }

    public function isAvailable(): bool
    {
        return !empty($this->getApiKey());
    }

    public function getPriority(): int
    {
        return 10;
    }

    private function mapToDto(array $article): NewsArticleDTO
    {
        $url = $article['url'] ?? '';
        
        return new NewsArticleDTO(
            title: $article['title'] ?? 'بدون عنوان',
            snippet: $article['description'] ?? '',
            url: $url,
            sourceName: $article['newsSource'] ?? 'GNews',
            sourceDomain: NewsArticleDTO::extractDomain($url),
            sourceApi: 'gnews',
            imageUrl: $article['image'] ?? null,
            publishedAt: isset($article['publishedAt']) 
                ? \DateTime::createFromFormat(\DateTime::ATOM, $article['publishedAt']) 
                : null,
            reliabilityScore: 0.70,
        );
    }
}