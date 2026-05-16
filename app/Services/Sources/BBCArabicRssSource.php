<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use App\Services\Sources\Traits\FiltersByKeywords;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

class BBCArabicRssSource implements NewsSourceInterface
{
    use FiltersByKeywords;

    private const RSS_URL = 'https://feeds.bbci.co.uk/arabic/rss.xml';
    private const TIMEOUT = 3;

    public function search(string $query, string $language, int $limit = 5): array
    {
        if ($language !== 'ar') {
            return [];
        }

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->withoutVerifying()
                ->get(self::RSS_URL);

            if (!$response->successful()) {
                return [];
            }

            $xml = new SimpleXMLElement($response->body(), LIBXML_NOCDATA);
            
            $allArticles = [];
            foreach ($xml->channel->item as $item) {
                $allArticles[] = $this->mapToDto($item);
            }

            return $this->filterByKeywords($allArticles, $query, $limit);

        } catch (\Throwable $e) {
            Log::error("{$this->getName()} RSS فشل: {$e->getMessage()}", [
                'url' => self::RSS_URL,
                'code' => $e->getCode(),
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    public function getName(): string { return 'BBC Arabic'; }
    public function getApiKey(): string { return 'rss_bbc_arabic'; }
    public function isAvailable(): bool { return true; }
    public function getPriority(): int { return 15; }

    private function mapToDto(SimpleXMLElement $item): NewsArticleDTO
    {
        $namespaces = $item->getNamespaces(true);
        $media = $item->children($namespaces['media'] ?? '');
        $imageUrl = $media->thumbnail->attributes()->url ?? null;

        $link = (string) $item->link;

        return new NewsArticleDTO(
            title: (string) $item->title,
            snippet: (string) $item->description,
            url: $link,
            sourceName: 'BBC Arabic',
            sourceDomain: 'bbc.com',
            sourceApi: 'bbc_arabic_rss',
            imageUrl: $imageUrl ? (string) $imageUrl : null,
            publishedAt: isset($item->pubDate) ? new \DateTime((string) $item->pubDate) : null,
            reliabilityScore: 0.95,
        );
    }
}