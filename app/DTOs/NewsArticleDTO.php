<?php

namespace App\DTOs;

readonly class NewsArticleDTO
{
    public function __construct(
        public string $title,
        public string $snippet,
        public string $url,
        public string $sourceName,
        public string $sourceDomain,
        public string $sourceApi,
        public ?string $imageUrl = null,
        public ?\DateTimeInterface $publishedAt = null,
        public float $reliabilityScore = 0.5,
    ) {}


    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'snippet' => $this->snippet,
            'source_url' => $this->url,
            'source_name' => $this->sourceName,
            'source_domain' => $this->sourceDomain,
            'source_api' => $this->sourceApi,
            'image_url' => $this->imageUrl,
            'published_at' => isset($this->publishedAt) 
                ? ($this->publishedAt instanceof \DateTimeInterface ? $this->publishedAt->format('Y-m-d H:i:s') : null)
                : null,
            'source_reliability' => $this->reliabilityScore,
        ];
    }

    public static function extractDomain(string $url): string
    {
        $parsed = parse_url($url);
        $host = $parsed['host'] ?? $url;
        
        return str_replace('www.', '', $host);
    }
}