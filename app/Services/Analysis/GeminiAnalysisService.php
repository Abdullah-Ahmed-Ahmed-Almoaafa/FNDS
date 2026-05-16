<?php

namespace App\Services\Analysis;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiAnalysisService
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent';
    private const TIMEOUT = 20;

    /**
     * تحليل الخبر بناءً على المصادر (المرحلة 2)
     */
    public function analyze(string $originalText, array $sources): ?array
    {
        $apiKey = config('services.gemini.key');
        if (!$apiKey) {
            Log::warning('Gemini API key not configured');
            return null;
        }

        $prompt = $this->buildPrompt($originalText, $sources);

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->post(self::ENDPOINT . '?key=' . $apiKey, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ]
                ]);

            if (!$response->successful()) {
                Log::warning("Gemini API error: {$response->status()} - " . $response->body());
                return null;
            }

            $result = $response->json();
            $text = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if ($text) {
                $parsed = $this->parseResponse($text);
                Log::info("Gemini analysis: " . json_encode($parsed, JSON_UNESCAPED_UNICODE));
                return $parsed;
            }

            return null;

        } catch (\Throwable $e) {
            Log::error("Gemini Exception: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * ✅ جديد: تقييم كفاية المصادر (المرحلة 1)
     * يعيد معلومات عن ما إذا كانت المصادر كافية للتقييم،
     * وإذا لم تكن كافية، يقترح كلمات مفتاحية بديلة للبحث.
     */
    public function evaluateSourcesAdequacy(string $originalText, array $sources): ?array
    {
        $apiKey = config('services.gemini.key');
        if (!$apiKey) return null;

        $sourcesText = '';
        foreach ($sources as $i => $source) {
            $title = $source['title'] ?? '';
            $classification = $source['classification'] ?? 'محايد';
            $sourcesText .= ($i + 1) . ". {$title} (تصنيف: {$classification})\n";
        }

        $prompt = <<<PROMPT
أنت خبير في تدقيق المعلومات. لديك الخبر التالي ومجموعة من المصادر التي تم جمعها من الإنترنت.

الخبر:
{$originalText}

المصادر المتاحة:
{$sourcesText}

المطلوب منك:
1. هل هذه المصادر كافية لتحديد ما إذا كان الخبر موثوقاً أم لا؟ أجب بـ "نعم" أو "لا".
2. نسبة كفاية المصادر (رقم بين 0 و 1، حيث 1 تعني كافية تماماً).
3. إذا كانت الإجابة "لا"، اقترح 2-3 كلمات مفتاحية (بالعربية أو الإنجليزية حسب لغة الخبر) للبحث في الإنترنت للحصول على مصادر أفضل.

أعد الرد بتنسيق JSON فقط، مثال:
{
  "adequate": false,
  "adequacy_score": 0.3,
  "reason": "المصادر لا تناقش الخبر مباشرة",
  "suggested_keywords": ["وقف إطلاق النار", "غزة 2025"]
}
PROMPT;

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->post(self::ENDPOINT . '?key=' . $apiKey, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ]
                ]);

            if (!$response->successful()) {
                Log::warning("Gemini evaluateSources error: {$response->status()}");
                return null;
            }

            $result = $response->json();
            $text = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if ($text) {
                $parsed = $this->parseAdequacyResponse($text);
                Log::info("Gemini adequacy: " . json_encode($parsed, JSON_UNESCAPED_UNICODE));
                return $parsed;
            }

            return null;

        } catch (\Throwable $e) {
            Log::error("Gemini evaluateSources Exception: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * ✅ جديد: التحليل الذاتي (المرحلة 3)
     * يستخدم المعرفة العامة للنموذج لتقييم الخبر
     */
    public function deepAnalyze(string $originalText): ?array
    {
        $apiKey = config('services.gemini.key');
        if (!$apiKey) return null;

        $prompt = <<<PROMPT
أنت خبير في الشؤون العالمية والأخبار. بناءً على معرفتك العامة حتى الآن، قم بتقييم الخبر التالي.

الخبر:
{$originalText}

ملاحظة: لا توجد مصادر متاحة للتقييم، لذا اعتمد على معرفتك العامة فقط.

المطلوب منك:
1. تقييم عام لمصداقية الخبر: "موثوق" أو "غير موثوق" أو "غير مؤكد".
2. نسبة ثقة تقديرية (رقم بين 0 و 1).
3. سبب مختصر (بالعربية) يشرح التقييم، مع الإشارة إلى أن "التحليل استند إلى المعرفة العامة وقد لا يكون دقيقاً".
4. نصيحة للمستخدم (اختياري).

أعد الرد بتنسيق JSON فقط، مثال:
{
  "status": "غير مؤكد",
  "confidence": 0.5,
  "reason": "بناءً على معرفتي العامة، هذا الخبر غير مؤكد. لم يتم التحقق من مصادر مباشرة.",
  "action_message": "ينصح بالتحقق من مصادر موثوقة."
}
PROMPT;

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->post(self::ENDPOINT . '?key=' . $apiKey, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ]
                ]);

            if (!$response->successful()) {
                Log::warning("Gemini deepAnalyze error: {$response->status()}");
                return null;
            }

            $result = $response->json();
            $text = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if ($text) {
                $parsed = $this->parseResponse($text);
                Log::info("Gemini deepAnalysis: " . json_encode($parsed, JSON_UNESCAPED_UNICODE));
                return $parsed;
            }

            return null;

        } catch (\Throwable $e) {
            Log::error("Gemini deepAnalyze Exception: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * تحليل رد تقييم الكفاية
     */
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