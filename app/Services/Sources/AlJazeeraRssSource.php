<?php

namespace App\Services\Sources;

use App\DTOs\NewsArticleDTO;
use App\Services\Sources\Contracts\NewsSourceInterface;
use App\Services\Sources\Traits\FiltersByKeywords;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

class AlJazeeraRssSource implements NewsSourceInterface
{
    use FiltersByKeywords;

    private const RSS_URL = 'https://feedx.net/rss/aljazeera.xml';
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

    public function getName(): string { return 'Al Jazeera'; }
    public function getApiKey(): string { return 'rss_aljazeera'; }
    public function isAvailable(): bool { return true; }
    public function getPriority(): int { return 16; }

    private function mapToDto(SimpleXMLElement $item): NewsArticleDTO
    {
        $link = (string) $item->link;
        $imageUrl = null;
        if ($item->enclosure) {
            $attrs = $item->enclosure->attributes();
            $type = (string) $attrs['type'];
            if (str_starts_with($type, 'image')) {
                $imageUrl = (string) $attrs['url'];
            }
        }

        return new NewsArticleDTO(
            title: (string) $item->title,
            snippet: strip_tags((string) $item->description),
            url: $link,
            sourceName: 'Al Jazeera',
            sourceDomain: 'aljazeera.net',
            sourceApi: 'aljazeera_rss',
            imageUrl: $imageUrl,
            publishedAt: isset($item->pubDate) ? new \DateTime((string) $item->pubDate) : null,
            reliabilityScore: 0.90,
        );
    }
}