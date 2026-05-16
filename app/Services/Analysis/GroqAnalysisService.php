<?php

namespace App\Services\Analysis;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqAnalysisService
{
    private const ENDPOINT = 'https://api.groq.com/openai/v1/chat/completions';
    private const TIMEOUT = 30;
    private const MODEL = 'llama-3.3-70b-versatile';

    /**
     * تحليل الخبر بناءً على المصادر (المرحلة 2)
     */
    public function analyze(string $originalText, array $sources): ?array
    {
        $apiKey = config('services.groq.key');
        if (!$apiKey) {
            Log::warning('Groq API key not configured');
            return null;
        }

        $prompt = $this->buildPrompt($originalText, $sources);

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->withToken($apiKey)
                ->post(self::ENDPOINT, [
                    'model' => self::MODEL,
                    'messages' => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'max_tokens' => 300,
                    'temperature' => 0.2,
                ]);

            if (!$response->successful()) {
                Log::warning("Groq API error: {$response->status()} - " . $response->body());
                return null;
            }

            $result = $response->json();
            $text = $result['choices'][0]['message']['content'] ?? null;

            if ($text) {
                $parsed = $this->parseResponse($text);
                Log::info("Groq analysis: " . json_encode($parsed, JSON_UNESCAPED_UNICODE));
                return $parsed;
            }

            return null;

        } catch (\Throwable $e) {
            Log::error("Groq Exception: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * ✅ جديد: تقييم كفاية المصادر (المرحلة 1)
     */
    public function evaluateSourcesAdequacy(string $originalText, array $sources): ?array
    {
        $apiKey = config('services.groq.key');
        if (!$apiKey) return null;

        $sourcesText = '';
        foreach ($sources as $i => $source) {
            $title = $source['title'] ?? '';
            $classification = $source['classification'] ?? 'محايد';
            $sourcesText .= ($i + 1) . ". {$title} (تصنيف: {$classification})\n";
        }

        $prompt = <<<PROMPT
أنت خبير في تدقيق المعلومات. لديك الخبر التالي ومجموعة من المصادر.

الخبر:
{$originalText}

المصادر المتاحة:
{$sourcesText}

المطلوب منك:
1. هل هذه المصادر كافية لتحديد ما إذا كان الخبر موثوقاً أم لا؟ أجب بـ "نعم" أو "لا".
2. نسبة كفاية المصادر (رقم بين 0 و 1، حيث 1 تعني كافية تماماً).
3. إذا كانت الإجابة "لا"، اقترح 2-3 كلمات مفتاحية للبحث عن مصادر أفضل.

أعد الرد بتنسيق JSON فقط. مثال:
{
  "adequate": false,
  "adequacy_score": 0.3,
  "reason": "المصادر لا تناقش الخبر مباشرة",
  "suggested_keywords": ["وقف إطلاق النار", "غزة"]
}
PROMPT;

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->withToken($apiKey)
                ->post(self::ENDPOINT, [
                    'model' => self::MODEL,
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                    'max_tokens' => 200,
                    'temperature' => 0.2,
                ]);

            if (!$response->successful()) {
                Log::warning("Groq evaluateSources error: {$response->status()}");
                return null;
            }

            $result = $response->json();
            $text = $result['choices'][0]['message']['content'] ?? null;

            if ($text) {
                $parsed = $this->parseAdequacyResponse($text);
                Log::info("Groq adequacy: " . json_encode($parsed, JSON_UNESCAPED_UNICODE));
                return $parsed;
            }

            return null;

        } catch (\Throwable $e) {
            Log::error("Groq evaluateSources Exception: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * ✅ جديد: التحليل الذاتي (المرحلة 3)
     */
    public function deepAnalyze(string $originalText): ?array
    {
        $apiKey = config('services.groq.key');
        if (!$apiKey) return null;

        $prompt = <<<PROMPT
أنت خبير في الشؤون العالمية والأخبار. بناءً على معرفتك العامة حتى الآن، قم بتقييم الخبر التالي.

الخبر:
{$originalText}

ملاحظة: لا توجد مصادر متاحة، لذا اعتمد على معرفتك العامة فقط.

المطلوب:
1. تقييم: "موثوق" أو "غير موثوق" أو "غير مؤكد".
2. نسبة ثقة (0 إلى 1).
3. سبب بالعربية مع الإشارة إلى أن "التحليل استند إلى المعرفة العامة".
4. نصيحة للمستخدم.

أعد الرد بتنسيق JSON فقط. مثال:
{
  "status": "غير مؤكد",
  "confidence": 0.5,
  "reason": "بناءً على معرفتي العامة، الخبر غير مؤكد. لم يتم التحقق من مصادر مباشرة.",
  "action_message": "ينصح بالتحقق من مصادر موثوقة."
}
PROMPT;

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->withToken($apiKey)
                ->post(self::ENDPOINT, [
                    'model' => self::MODEL,
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                    'max_tokens' => 200,
                    'temperature' => 0.3,
                ]);

            if (!$response->successful()) {
                Log::warning("Groq deepAnalyze error: {$response->status()}");
                return null;
            }

            $result = $response->json();
            $text = $result['choices'][0]['message']['content'] ?? null;

            if ($text) {
                $parsed = $this->parseResponse($text);
                Log::info("Groq deepAnalysis: " . json_encode($parsed, JSON_UNESCAPED_UNICODE));
                return $parsed;
            }

            return null;

        } catch (\Throwable $e) {
            Log::error("Groq deepAnalyze Exception: {$e->getMessage()}");
            return null;
        }
    }

    private function parseAdequacyResponse(string $text): ?array
    {
        $jsonStart = strpos($text, '{');
        $jsonEnd = strrpos($text, '}');
        if ($jsonStart === false || $jsonEnd === false) return null;

        $json = substr($text, $jsonStart, $jsonEnd - $jsonStart + 1);
        $data = json_decode($json, true);
        if (!is_array($data)) return null;

        return [
            'adequate' => ($data['adequate'] ?? 'لا') === 'نعم' ? true : false,
            'adequacy_score' => floatval($data['adequacy_score'] ?? 0),
            'reason' => $data['reason'] ?? null,
            'suggested_keywords' => $data['suggested_keywords'] ?? [],
        ];
    }

    private function buildPrompt(string $originalText, array $sources): string
    {
        $sourcesText = '';
        foreach ($sources as $i => $source) {
            $title = $source['title'] ?? '';
            $classification = $source['classification'] ?? 'محايد';
            $sourcesText .= ($i + 1) . ". {$title} (تصنيف: {$classification})\n";
        }

        return <<<PROMPT
أنت خبير في كشف الأخبار الزائفة. حلل الخبر التالي بناءً على المصادر المرفقة فقط. إذا لم تكن المصادر كافية للحكم، قل "غير مؤكد".

الخبر:
{$originalText}

المصادر:
{$sourcesText}

أعد الرد بتنسيق JSON فقط:
{
  "status": "موثوق / غير موثوق / غير مؤكد",
  "confidence": 0.0 إلى 1.0,
  "reason": "سبب التقييم بالعربية",
  "action_message": "نصيحة مختصرة إن لزم الأمر"
}
PROMPT;
    }

    private function parseResponse(string $text): ?array
    {
        $jsonStart = strpos($text, '{');
        $jsonEnd = strrpos($text, '}');
        if ($jsonStart === false || $jsonEnd === false) return null;

        $json = substr($text, $jsonStart, $jsonEnd - $jsonStart + 1);
        $data = json_decode($json, true);
        if (!is_array($data)) return null;

        return [
            'status' => $data['status'] ?? null,
            'confidence' => floatval($data['confidence'] ?? 0),
            'reason' => $data['reason'] ?? null,
            'action_message' => $data['action_message'] ?? null,
        ];
    }
}