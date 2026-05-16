<?php

namespace App\Jobs;

use App\Models\BatchJob;
use App\Services\CsvSearchService;
use App\Services\ChatService;
use App\Services\MessageService;
use App\Services\Analysis\LanguageDetectionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessCsvSearchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries = 1;

    public function __construct(
        public BatchJob $batchJob
    ) {}

    public function handle(
        CsvSearchService $csvSearch,
        LanguageDetectionService $languageService,
        ChatService $chatService,
        MessageService $messageService
    ): void {
        // 1. تحديث الحالة إلى reading
        $this->batchJob->update(['status' => 'reading']);

        // 2. كشف لغة النص مرة واحدة فقط خارج الحلقة!
        $searchLang = $languageService->detect($this->batchJob->search_text)['language'];

        // 3. البحث في الملف (تم إزالة التتبع للسرعة)
        $match = $csvSearch->findClosestMatch(
            $this->batchJob->filename,
            $this->batchJob->search_text,
            $searchLang
        );

        // 4. التحقق من النتيجة
        if (!$match) {
            $this->batchJob->update([
                'status' => 'no_match',
                'results_summary' => ['message' => 'لم يتم العثور على خبر مشابه في الملف.']
            ]);
            return;
        }

        // 5. إنشاء المحادثة والرسالة وتحديث الحالة إلى analyzing
        $matchedContent = $match['content'];
        $chat = $chatService->createChat(
            userId: $this->batchJob->user_id,
            title: 'تحليل من CSV: ' . mb_substr($matchedContent, 0, 50) . '...'
        );
        
        // sendMessage ستقوم بتشغيل PerformNewsJob تلقائياً!
        $message = $messageService->sendMessage($chat->id, $matchedContent, $this->batchJob->user_id);

        $this->batchJob->update([
            'status' => 'analyzing',
            'results_summary' => [
                'matched_content' => $matchedContent,
                'similarity' => round($match['_similarity'] * 100, 1),
                'chat_id' => $chat->id,
                'message_id' => $message->id,
            ]
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("ProcessCsvSearchJob failed for BatchJob ID: {$this->batchJob->id} - " . $exception->getMessage());
        $this->batchJob->update([
            'status' => 'failed',
            'results_summary' => ['error' => 'حدث خطأ أثناء معالجة الملف.']
        ]);
    }
}