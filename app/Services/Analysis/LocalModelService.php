<?php

namespace App\Services\Analysis;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * خدمة الاتصال بنموذج AraBERT المحلي
 * مستقلة تماماً عن نظام التحليل الرئيسي
 */
class LocalModelService
{
    private function getBaseUrl(): string
    {
        return config('services.local_model.url', 'http://127.0.0.1:5000');
    }

    private const TIMEOUT = 30;

    /**
     * هل خدمة النموذج متاحة ومحملة؟
     */
    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(5)
                ->get($this->getBaseUrl() . '/health');

            if (!$response->successful()) {
                Log::warning('LocalModel health check failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return false;
            }

            return ($response->json('model_loaded') ?? false) === true;
        } catch (\Throwable $e) {
            Log::warning('LocalModel connection failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * تحليل نص خبر واحد
     */
    public function analyze(string $text): ?array
    {
        try {
            $response = Http::timeout(self::TIMEOUT)
                ->post($this->getBaseUrl() . '/analyze', [
                    'text' => $text,
                ]);

            if (!$response->successful()) {
                Log::warning('LocalModel: فشل طلب التحليل', [
                    'status' => $response->status(),
                ]);
                return null;
            }

            $result = $response->json();

            if (!isset($result['label'], $result['confidence'])) {
                Log::warning('LocalModel: رد غير صالح');
                return null;
            }

            // ✅ التصحيح الحاسم: نعتمد على الحقل label الإنجليزي فقط
            $rawLabel = strtolower($result['label']);
            $result['label'] = $rawLabel;
            $result['label_ar'] = ($rawLabel === 'real') ? 'حقيقي' : 'مزيف';

            // توحيد الاحتمالات إن وجدت
            if (isset($result['probabilities'])) {
                $normalized = [];
                foreach ($result['probabilities'] as $key => $val) {
                    $normalized[strtolower($key)] = $val;
                }
                $result['probabilities'] = $normalized;
            }

            return $result;

        } catch (\Throwable $e) {
            Log::error("LocalModel: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * تحليل دفعة من النصوص
     */
    public function analyzeBatch(array $texts): array
    {
        $results = [];
        foreach ($texts as $index => $text) {
            $result = $this->analyze($text);
            $results[$index] = $result ?? ['error' => 'فشل التحليل'];
        }
        return $results;
    }
}