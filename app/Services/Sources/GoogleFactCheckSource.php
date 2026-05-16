<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleFactCheckSource implements NewsSourceInterface
{
    private const TIMEOUT = 10;

    public function search(string $query, string $language, int $limit = 5): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        $langCode = $language === 'ar' ? 'ar' : 'en';

        $endpoint = 'https://factchecktools.googleapis.com/v1alpha1/claims:search';

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->get($endpoint, [
                    'query' => $query,
                    'languageCode' => $langCode,
                    'pageSize' => $limit,
                    'key' => $this->getApiKey(),
                ]);

            if (!$response->successful()) {
                Log::warning("Google Fact Check error: {$response->status()}");
                return [];
            }

            $data = $response->json();
            $claims = $data['claims'] ?? [];

            return array_filter(array_map(
                fn($claim) => $this->mapToDto($claim),
                $claims
            ));

        } catch (\Throwable $e) {
            Log::error("Google Fact Check Exception: {$e->getMessage()}");
            return [];
        }
    }

    public function getName(): string { return 'Google Fact Check'; }
    public function getApiKey(): string { return config('services.google_fact_check.key') ?? ''; }
    public function isAvailable(): bool { return !empty($this->getApiKey()); }
    
    public function getPriority(): int 
    { 
        return 5;
    }

    private function mapToDto(array $claim): NewsArticleDTO
    {
        $claimReview = $claim['claimReview'][0] ?? [];
        $publisher = $claimReview['publisher'] ?? [];
        $url = $claimReview['url'] ?? '';
        
        $textualRating = $claimReview['textualRating'] ?? '';

        return new NewsArticleDTO(
            title: mb_substr($claim['text'] ?? 'بدون عنوان', 0, 250),
            snippet: "تقييم: {$textualRating}",
            url: $url,
            sourceName: $publisher['name'] ?? 'Google Fact Check',
            sourceDomain: NewsArticleDTO::extractDomain($url),
            sourceApi: 'google_fact_check',
            imageUrl: $publisher['logo']['url'] ?? null,
            publishedAt: isset($claimReview['publishDate']) 
                ? new \DateTime($claimReview['publishDate']) 
                : null,
            reliabilityScore: 0.99,
        );
    }
}