<?php

namespace App\Services\Analysis;

use App\DTOs\NewsArticleDTO;

class ScoringService
{
    private const THRESHOLD_RELIABLE = 0.60;
    private const THRESHOLD_UNRELIABLE = 0.30;
    private const TIME_DECAY_LAMBDA = 0.05;

    private const ARABIC_NEGATION_PHRASES = [
        'لم يتم التأكد', 'لا أساس له', 'لا صحة لهذا',
        'لم يحدث', 'ليس صحيحاً', 'غير صحيح',
        'شائعة لا أساس', 'إشاعة كاذبة', 'مكذوبة',
        'نفت بشكل قاطع', 'تبين عدم صحة', 'ليس لهذا أساس',
        'نفى بشكل كامل', 'ليس له صحة', 'ما من صحة',
        'لا دليل على', 'ليس موثوقاً', 'معلومات مضللة'
    ];

    private const ENGLISH_NEGATION_PHRASES = [
        'no evidence', 'not true', 'did not happen', 'false information',
        'misleading claim', 'unfounded', 'debunked', 'factually incorrect',
        'no truth to', 'denied the claim', 'baseless claim'
    ];

    private const ARABIC_NEGATION_WORDS = [
        'شائعة', 'شائعات', 'إشاعة', 'مزعوم', 'مكذوب', 'زائف', 'باطل'
    ];

    private const ENGLISH_NEGATION_WORDS = [
        'fake', 'false', 'hoax', 'rumor', 'rumour', 'debunked'
    ];

    private const CONFIRMATION_WORDS = [
        'أكد', 'أكدت', 'تؤكد', 'أفادت', 'أعلن', 'أعلنت', 'وقعت', 'وقع',
        'confirmed', 'reported', 'officials said', 'occurred', 'happened'
    ];

    public function __construct(
        private readonly WeightsCalculator $weightsCalculator
    ) {}

    /**
     * حساب النتيجة النهائية للتحليل.
     */
    public function calculate(
        array $sources,
        int $supportingCount,
        int $contradictingCount,
        array $userKeywords = [],
        array $negatingSourceNames = []
    ): array {
        $totalSources = count($sources);

        if ($totalSources === 0) {
            return [
                'status' => 'غير مؤكد',
                'confidence' => 0.0,
                'reason' => 'لم أتمكن من تأكيد هذا الخبر. المصادر الإخبارية المتاحة لم تنشر تقارير تتطابق مع هذا الموضوع بدقة كافية.',
                'action' => 'rephrase',
                'action_message' => 'نصيحة: حاول إعادة صياغة الخبر بكلمات مباشرة ومختصرة.'
            ];
        }

        // المقاييس الوسيطة
        $avgSimilarity = $this->calculateAverageSimilarity($sources, $userKeywords);
        $timeContext = $this->calculateSmoothTimePenalty($sources);
        $authorityContext = $this->calculateAuthorityScore($sources);

        // الحصول على الأوزان الديناميكية من الـ Calculator
        $weights = $this->weightsCalculator->calculateWeights(
            avgSimilarity: $avgSimilarity,
            avgReliabilityScore: $authorityContext['avg_score']
        );

        // المؤشرات
        $sourcesRatio = min($supportingCount / 5, 1.0);
        $stanceScore = $contradictingCount > 0 ? 0.0 : 0.8;

        // الدرجة الخام
        $rawScore = (
            ($weights['sources_count'] * $sourcesRatio) +
            ($weights['reliability'] * $authorityContext['avg_score']) +
            ($weights['text_match'] * $avgSimilarity) +
            ($weights['stance'] * $stanceScore)
        );

        // تطبيق عقوبة الزمن
        $finalScore = $rawScore * $timeContext['avg_penalty'];
        $finalScore = min(max($finalScore, 0.0), 1.0);

        // تحديد الحالة والإجراء
        $status = $this->determineStatus($finalScore, $contradictingCount);

        $action = 'normal';
        $actionMessage = 'الخبر خاضع للتحليل القياسي، لا توجد إشارات استثنائية حالياً.';
        if ($finalScore > 0.8) {
            $action = 'verified';
            $actionMessage = 'الخبر موثق جراء تطابق كبير بين المصادر الرسمية.';
        } elseif ($contradictingCount > 0) {
            $action = 'check_contradictions';
            $actionMessage = 'تنبيه: هناك تضارب واضح في الروايات، يرجى قراءة المصادر المنفية بعناية.';
        } elseif ($finalScore < 0.3) {
            $action = 'low_confidence_retry';
            $actionMessage = 'نسبة الثقة منخفضة؛ جرب البحث باستخدام كلمات مفتاحية مختلفة.';
        }

        $reasonContext = [
            'status' => $status,
            'supporting' => $supportingCount,
            'contradicting' => $contradictingCount,
            'total' => $totalSources,
            'similarity' => $avgSimilarity,
            'top_sources' => $authorityContext['top_sources'],
            'negating_sources' => array_unique($negatingSourceNames),
            'time_status' => $timeContext['status'],
        ];

        return [
            'status' => $status,
            'confidence' => round($finalScore, 2),
            'reason' => $this->generateContextualReason($reasonContext),
            'action' => $action,
            'action_message' => $actionMessage,
        ];
    }

    // ---------- الدوال المساعدة (دون تغيير) ----------

    public function classifySources(array $sources, string $language = 'ar'): array
    {
        $supporting = 0;
        $contradicting = 0;
        $neutral = 0;
        $classificationMap = [];

        foreach ($sources as $source) {
            $textToAnalyze = mb_strtolower($source->title . ' ' . $source->snippet);
            
            if ($source->sourceApi === 'google_fact_check') {
                if ($this->isFactCheckNegative($source->snippet)) {
                    $classificationMap[$source->url] = 'contradicting';
                    $contradicting++;
                } else {
                    $classificationMap[$source->url] = 'supporting';
                    $supporting++;
                }
                continue;
            }

            if ($this->containsNegationPhrase($textToAnalyze, $language)) {
                $classificationMap[$source->url] = 'contradicting';
                $contradicting++;
            } elseif ($this->containsConfirmation($textToAnalyze)) {
                $classificationMap[$source->url] = 'supporting';
                $supporting++;
            } else {
                $classificationMap[$source->url] = 'neutral';
                $neutral++;
            }
        }

        return [
            'supporting' => $supporting,
            'contradicting' => $contradicting,
            'neutral' => $neutral,
            'map' => $classificationMap,
        ];
    }

    private function calculateAuthorityScore(array $sources): array
    {
        $totalScore = 0;
        $topSources = [];
        foreach ($sources as $source) {
            $totalScore += $source->reliabilityScore;
            if ($source->reliabilityScore >= 0.8 && count($topSources) < 3) {
                $topSources[] = $source->sourceName;
            }
        }
        return [
            'avg_score' => $totalScore / max(count($sources), 1),
            'top_sources' => $topSources,
            'negating_sources' => [],
        ];
    }

    private function calculateSmoothTimePenalty(array $sources): array
    {
        $totalPenalty = 0;
        $isOldNews = false;
        foreach ($sources as $source) {
            if (!$source->publishedAt) {
                $totalPenalty += 0.5;
                continue;
            }
            $daysDiff = now()->diffInDays($source->publishedAt);
            $penalty = exp(-self::TIME_DECAY_LAMBDA * $daysDiff);
            $totalPenalty += $penalty;
            if ($daysDiff > 14) $isOldNews = true;
        }
        return [
            'avg_penalty' => $totalPenalty / max(count($sources), 1),
            'status' => $isOldNews ? 'old' : 'recent',
        ];
    }

    private function containsNegationPhrase(string $text, string $lang): bool
    {
        $phrases = $lang === 'en' ? self::ENGLISH_NEGATION_PHRASES : self::ARABIC_NEGATION_PHRASES;
        foreach ($phrases as $phrase) {
            if (mb_strpos($text, $phrase) !== false) return true;
        }
        $words = $lang === 'en' ? self::ENGLISH_NEGATION_WORDS : self::ARABIC_NEGATION_WORDS;
        foreach ($words as $word) {
            if (mb_strpos($text, $word) !== false) return true;
        }
        return false;
    }

    private function containsConfirmation(string $text): bool
    {
        foreach (self::CONFIRMATION_WORDS as $word) {
            if (mb_strpos($text, $word) !== false) return true;
        }
        return false;
    }

    private function isFactCheckNegative(string $snippet): bool
    {
        $negativePhrases = ['مضلل', 'خاطئ', 'زائف', 'مكذوب', 'False', 'Misleading', 'Fake', 'Scam', 'Not True'];
        foreach ($negativePhrases as $phrase) {
            if (mb_strpos($snippet, $phrase) !== false) return true;
        }
        return false;
    }

    private function calculateAverageSimilarity(array $sources, array $userKeywords): float
    {
        if (empty($userKeywords)) return 0.5;
        $words = array_map('mb_strtolower', array_column($userKeywords, 'word'));
        $totalSimilarity = 0;
        $validSources = 0;
        foreach ($sources as $source) {
            $articleText = mb_strtolower($source->title . ' ' . $source->snippet);
            $articleWords = array_unique(preg_split('/\s+/', $articleText));
            $intersection = array_intersect($words, $articleWords);
            $union = array_unique(array_merge($words, $articleWords));
            if (count($union) > 0) {
                $totalSimilarity += count($intersection) / count($union);
                $validSources++;
            }
        }
        return $validSources > 0 ? ($totalSimilarity / $validSources) : 0.0;
    }

    private function determineStatus(float $score, int $contradictingCount): string
    {
        if ($contradictingCount > 0 && $score < 0.5) {
            return 'غير موثوق';
        }
        if ($score >= self::THRESHOLD_RELIABLE) return 'موثوق';
        if ($score <= self::THRESHOLD_UNRELIABLE) return 'غير موثوق';
        return 'غير مؤكد';
    }

    private function generateContextualReason(array $ctx): string
    {
        $parts = [];
        if (!empty($ctx['top_sources'])) {
            $topNames = implode(' و ', array_unique($ctx['top_sources']));
            $parts[] = "اعتمد التحليل بشكل أساسي على مصادر موثوقة مثل: ({$topNames}).";
        } else {
            $parts[] = "تم فحص {$ctx['total']} مصادر إخبارية.";
        }

        if ($ctx['contradicting'] > 0 && !empty($ctx['negating_sources'])) {
            $negNames = implode(' و ', array_unique($ctx['negating_sources']));
            $parts[] = "تم رصد مصادر ({$negNames}) تتضمن لغة نفي أو تصنيفاً سلبياً للخبر، مما يقلل نسبة الثقة بشكل كبير.";
        } elseif ($ctx['contradicting'] > 0) {
            $parts[] = "تم رصد {$ctx['contradicting']} مصدر(مصادر) تتضمن لغة نفي صريح.";
        }

        $similarityPercent = round($ctx['similarity'] * 100);
        if ($ctx['similarity'] < 0.15) {
            $parts[] = "نسبة التطابق منخفضة جداً ({$similarityPercent}%)، مما يشير إلى أن المصادر قد لا تتحدث عن الخبر نفسه.";
        } elseif ($ctx['similarity'] >= 0.4) {
            $parts[] = "نسبة تطابق عالية مع عناوين الأخبار ({$similarityPercent}%).";
        }

        if ($ctx['time_status'] === 'old') {
            $parts[] = "تنبيه: أغلب المصادر المسترجعة تعود لأكثر من أسبوعين، مما يقلل من دقة التأكيد الزمني.";
        }

        if ($ctx['status'] === 'موثوق') {
            $parts[] = "الخلاصة: تتوافق تفاصيل الخبر بشكل كبير مع التقارير المنشورة في وسائل الإعلام.";
        } elseif ($ctx['status'] === 'غير موثوق') {
            $parts[] = "الخلاصة: المؤشرات السلبية (نفي مصادر / ضعف التطابق) تجعل تصنيف هذا الخبر 'غير موثوق'.";
        } else {
            $parts[] = "الخلاصة: البيانات المتاحة متضاربة أو غير كافية لاتخاذ قرار حاسم.";
        }

        return implode(' ', $parts);
    }
}