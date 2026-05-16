<?php

namespace App\Jobs;

use App\Events\MessageAnalysisCompleted;
use App\Models\Message;
use App\Services\Analysis\NewsAnalysisService;
use App\Services\SlackAlertService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PerformNewsAnalysis implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * عدد المحاولات عند الفشل
     */
    public int $tries = 3;

    /**
     * مهلة التنفيذ (بالثواني)
     * 60 ثانية كافية لجلب البيانات من APIs
     */
    public int $timeout = 60;

    public function backoff(): array
    {
        return [5, 10];
    }

    /**
     * @param Message $message
     */
    public function __construct(
        public Message $message
    ) {}

    /**
     * تنفيذ التحليل
     */
    public function handle(NewsAnalysisService $analysisService): void
    {
        $startTime = microtime(true);

        try {
            // 1. تحديث الحالة إلى "جاري التحليل"
            $this->message->markAsProcessing();
            Log::info("بدء تحليل الرسالة #{$this->message->id}");

            // 2. تشغيل خدمة التحليل
            $result = $analysisService->analyze($this->message->content);

            // 3. حساب وقت المعالجة
            $processingTime = (int) ((microtime(true) - $startTime) * 1000);

            // 4. حفظ النتيجة
            $analysis = $this->message->analysis()->updateOrCreate(
                ['message_id' => $this->message->id],
                [
                    'status' => $result->status,
                    'confidence' => $result->confidence,
                    'language_detected' => $result->language,
                    'language_confidence' => $result->languageConfidence,
                    'keywords_extracted' => $result->keywords,
                    'normalized_text' => $result->normalizedText,
                    'sources_count' => (int) ($result->sourcesCount ?? 0),
                    'supporting_count' => (int) ($result->supportingCount ?? 0),
                    'contradicting_count' => (int) ($result->contradictingCount ?? 0),
                    'neutral_count' => (int) ($result->neutralCount ?? 0),
                    'processing_time_ms' => $processingTime,
                    'apis_used' => $result->apisUsed,
                    'was_cached' => $result->wasCached,
                    'content_hash' => $result->contentHash,
                    'reason' => $result->reason,
                ]
            );

            // 5. حفظ المصادر مع التصنيف الذكي
            $analysis->sources()->delete();
            foreach ($result->sources as $source) {
                $sourceData = $source->toArray();
                $sourceData['classification'] = $result->classificationMap[$source->url] ?? 'neutral';
                $analysis->sources()->create($sourceData);
            }

            // 6. تحديث حالة الرسالة
            $this->message->markAsCompleted();

            Log::info("اكتمل تحليل الرسالة #{$this->message->id} في {$processingTime}ms");

            // 7. بث Event للـ Frontend
            event(new MessageAnalysisCompleted(
                messageId: $this->message->id,
                chatId: $this->message->chat_id,
                analysis: $analysis->load('sources')
            ));

        } catch (\Throwable $e) {
            // تحديث حالة الرسالة إلى "فشل"
            $this->message->markAsFailed();

            // حفظ خطأ في التحليل (لو كان هناك سجل تحليل)
            if ($this->message->analysis) {
                $this->message->analysis->update([
                    'status' => 'خطأ في التحليل',
                    'error_message' => $e->getMessage(),
                ]);
            }

            Log::error("فشل تحليل الرسالة #{$this->message->id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            // إعادة المحاولة لو لم نستنفد المحاولات
            throw $e;
        }
    }

    /**
     * معالجة الفشل النهائي (بعد استنفاد المحاولات)
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("فشل نهائي في تحليل الرسالة #{$this->message->id}", [
            'error' => $exception->getMessage(),
        ]);

        // ✅ إرسال إشعار Slack (الخطوة الجديدة الوحيدة)
        $slack = app(SlackAlertService::class);
        $slack->sendError(
            title: "🚨 فشل تحليل رسالة #{$this->message->id}",
            message: "الخطأ: {$exception->getMessage()}\nالملف: {$exception->getFile()}:{$exception->getLine()}"
        );

        // بث event بالفشل للواجهة
        event(new MessageAnalysisCompleted(
            messageId: $this->message->id,
            chatId: $this->message->chat_id,
            error: 'فشل التحليل: ' . $exception->getMessage()
        ));
    }
}