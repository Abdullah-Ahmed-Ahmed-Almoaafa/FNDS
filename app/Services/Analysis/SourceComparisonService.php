<?php

namespace App\Services\Analysis;

use App\DTOs\NewsArticleDTO;
use Illuminate\Support\Facades\Log;

/**
 * خدمة مقارنة نتيجة النموذج مع المصدر الأصلي (الملف)
 * 
 * هذا هو المكون الإضافي الذي يضيف طبقة تحقق من المصدر الأصلي
 * AraBERT وحده لا يعتمد بالضرورة. المصدر الأصلي يُضاف كطبقة تحقق.
 */
class SourceComparisonService
{
    /**
     * مقارنة نتيجة النموذج مع ما يقوله المصدر الأصلي
     * 
     @param string $modelLabel تصنيف النموذج: 'real' أو 'fake'
     * @param float $modelConfidence ثقة النموذج: 0.0 - 1.0
     * @param string $sourceVerdict تصنيف المصدر الأصلي: 'حقيقي' أو 'مزيف' أو 'محايد'
     * @return array التقرير النهائي
     */
    public function compare(
        string $modelLabel,
        float $modelConfidence,
        string $sourceVerdict
    ): array {
        $modelIsFake = $modelLabel === 'fake';
        $sourceIsFake = in_array(
            strtolower($sourceVerdict),
            ['مزيف', 'fake', 'زائف', 'خاطئ', 'كاذب', 'مضلل', 'غير صحيح', 'غير موثوق', 'شائعة']
        );

        $sourceIsReal = in_array(
            strtolower($sourceVerdict),
            ['حقيقي', 'real', 'صحيح', 'موثوق', 'ثابت', 'مؤكد', 'رسمي']
        );
        $sourceIsUnverified = in_array(
            strtolower($sourceVerdict),
            ['محايد', 'unverified', 'غير مؤكد', 'بدون تصنيف', 'غير مصنف']
        );

        // ===== حالة 1: متفقان (كلاهما يقول نفس الشيء) =====
        if ($modelIsFake === $sourceIsFake && $sourceIsReal) {
            return $this->buildReport(
                'confirmed',           // متفقان
                $modelConfidence,
                'النموذج والمصدر الأصلي متفقان: كلاهما يقول "حقيقي"'
            );
        }

        // ===== حالة 2: متناقض (واحد يقول حقيقي والآخر مزيف) =====
        if ($modelIsFake !== $sourceIsFake) {
            return $this->buildReport(
                'contradicted',        // متناقض
                min($modelConfidence, 0.5), // نخفض الثقة لأنه متناقض
                'النموذج والمصدر الأصلي متناقضان: النموذج يقول "' . 
                ($modelIsFake ? 'مزيف' : 'حقيقي') . 
                '" والمصدر يقول "' . ($sourceIsReal ? 'حقيقي' : 'مزيف') . '"'
            );
        }

        // ===== حالة 3: المصدر يقول "محايد" (لا تصنيف) =====
        if ($sourceIsUnverified) {
            $adjustedConfidence = round($modelConfidence * 0.7, 2);
            return $this->buildReport(
                'unverified',          // غير مؤكد
                $adjustedConfidence,
                'المصدر الأصلي لا يحتوي على تصنيف واضح (محايد)، ' .
                'لكن النموذج يقول "' . ($modelIsFake ? 'مزيف' : 'حقيقي') . 
                '" (ثقة مخفضة بسبب غياب تصنيف المصدر)'
            );
        }

        // ===== حالة 4: المصدر يقول "مزيف" والنموذج يقول "مزيف" =====
        if ($sourceIsFake && $modelIsFake) {
            return $this->buildReport(
                'confirmed',
                $modelConfidence,
                'النموذج والمصدر الأصلي متفقان: كلاهما يقول "مزيف"'
            );
        }

        // ===== حالة 5: المصدر يقول "حقيقي" والنموذج يقول "حقيقي" =====
        if ($sourceIsReal && !$modelIsFake) {
            return $this->buildReport(
                'confirmed',
                $modelConfidence,
                'النموذج والمصدر الأصلي متفقان: كلاهما يقول "حقيقي"'
            );
        }

        // ===== حالة 6: عدم تطابق (fallback) =====
        return $this->buildReport(
            'mismatch',
            round($modelConfidence * 0.5, 2),
            'لم يتم التوصل إلى تصنيف المصدر الأصلي (صيغة غير معتادة أو قيمة غير متوقعة)'
        );
    }

    /**
     * بناء التقرير النهائي
     */
    private function buildReport(
        string $status,
        float $confidence,
        string $reason
    ): array {
        $statusMap = [
            'confirmed' => [
                'label' => '✅ متفقان',
                'color' => 'green',
                'description' => 'النموذج والمصدر الأصلي يقولان نفس الشيء.',
            ],
            'contradicted' => [
                'label' => '⚠️ متناقض',
                'color' => 'orange',
                'description' => 'النموذج والمصدر الأصلي متناقضان!',
            ],
            'unverified' => [
                'label' => '❓ غير مؤكد',
                'color' => 'yellow',
                'description' => 'المصدر الأصلي لا يحتوي على تصنيف واضح.',
            ],
            'mismatch' => [
                'label' => '❓ عدم تطابق',
                'color' => 'gray',
                'description' => 'لم يتم التوصل إلى تصنيف المصدر الأصلي.',
            ],
        ];

        $info = $statusMap[$status] ?? $statusMap['mismatch'];

        return [
            'status' => $status,
            'label' => $info['label'],
            'color' => $info['color'],
            'description' => $info['description'],
            'confidence' => round($confidence * 100, 1) . '%',
            'model_label' => ($modelIsFake ? 'مزيف' : 'حقيقي'),
            'source_verdict' => $sourceVerdict,
        ];
    }
}