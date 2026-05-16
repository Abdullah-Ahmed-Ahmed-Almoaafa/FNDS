<?php

namespace App\Services\Analysis;

use Illuminate\Support\Facades\Cache;

class AIAnalysisCacheService
{
    private const DEFAULT_TTL = 86400; // 24 ساعة

    /**
     * تخزين نتيجة تحليل AI.
     */
    public function put(string $contentHash, string $operation, array $data): void
    {
        $key = $this->buildKey($contentHash, $operation);
        Cache::put($key, $data, self::DEFAULT_TTL);
    }

    /**
     * استرجاع نتيجة مخزنة.
     */
    public function get(string $contentHash, string $operation): ?array
    {
        $key = $this->buildKey($contentHash, $operation);
        return Cache::get($key);
    }

    /**
     * هل توجد نتيجة مخزنة؟
     */
    public function has(string $contentHash, string $operation): bool
    {
        $key = $this->buildKey($contentHash, $operation);
        return Cache::has($key);
    }

    /**
     * بناء مفتاح موحد.
     */
    private function buildKey(string $contentHash, string $operation): string
    {
        return "ai:{$operation}:{$contentHash}";
    }
}