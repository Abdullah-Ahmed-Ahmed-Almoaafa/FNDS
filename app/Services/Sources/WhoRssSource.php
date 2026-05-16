<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use App\Services\Sources\Traits\FiltersByKeywords;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

class WhoRssSource implements NewsSourceInterface
{
    use FiltersByKeywords;

    private const RSS_URL = 'https://www.who.int/rssfeeds/emro/rss.xml';
    private const TIMEOUT = 3;

    public function search(string $query, string $language, int $limit = 5): array
    {
        if ($language !== 'ar') return [];

        try {
            $response = Http::timeout(self::TIMEOUT)->get(self::RSS_URL);
            if (!$response->successful()) return [];

            $xml = new SimpleXMLElement($response->body(), LIBXML_NOCDATA);
            $allArticles = [];
            foreach ($xml->channel->item as $item) {
                $allArticles[] = $this->mapToDto($item);
            }
            return $this->filterByKeywords($allArticles, $query, $limit);
        } catch (\Throwable $e) {
            Log::error("WHO RSS Exception: {$e->getMessage()}");
            return [];
        }
    }

    public function getName(): string { return 'WHO EMRO'; }
    public function getApiKey(): string { return 'rss_who'; }
    public function isAvailable(): bool { return true; }
    public function getPriority(): int { return 12; }

    private function mapToDto(SimpleXMLElement $item): NewsArticleDTO
    {
        return new NewsArticleDTO(
            title: (string) $item->title,
            snippet: strip_tags((string) $item->description),
            url: (string) $item->link,
            sourceName: 'WHO EMRO',
            sourceDomain: 'who.int',
            sourceApi: 'who_rss',
            imageUrl: null,
            publishedAt: isset($item->pubDate) ? new \DateTime((string) $item->pubDate) : null,
            reliabilityScore: 0.95,
        );
    }
}