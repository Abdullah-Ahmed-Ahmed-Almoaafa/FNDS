<?php

namespace App\Services;

use App\Jobs\PerformNewsAnalysis;
use App\Models\Chat;
use App\Models\Message;
use App\Repositories\ChatRepository;
use App\Repositories\MessageRepository;
use Illuminate\Support\Facades\DB;

class MessageService
{
    public function __construct(
        private readonly MessageRepository $messageRepository,
        private readonly ChatRepository $chatRepository,
        private readonly ChatService $chatService,
    ) {}

    /**
     * إرسال رسالة جديدة وتحديث عنوان المحادثة تلقائياً من أول رسالة.
     *
     * @param int $chatId
     * @param string $content
     * @param int|null $userId
     * @return Message
     */
    public function sendMessage(int $chatId, string $content, ?int $userId = null): Message
    {
        $resolvedUserId = $userId ?? auth()->id();

        return DB::transaction(function () use ($chatId, $content, $resolvedUserId) {
            $message = $this->messageRepository->create([
                'chat_id' => $chatId,
                'user_id' => $resolvedUserId,
                'type' => 'user',
                'content' => $content,
                'analysis_status' => 'pending',
            ]);

            $chat = Chat::findOrFail($chatId);
            
            // ✅ التعديل الجديد: نستخدم empty(trim(...)) لضمان التعامل مع null أو سلسلة فارغة
            if ($chat->message_count === 0 && empty(trim($chat->title ?? ''))) {
                $autoTitle = $this->chatService->generateTitleFromContent($content);
                $this->chatRepository->updateTitle($chat, $autoTitle);
                
                // تحديث الكائن المحلي ليعكس العنوان الجديد فوراً
                $chat->title = $autoTitle;
            }

            $this->chatRepository->incrementMessageCount($chat);

            PerformNewsAnalysis::dispatch($message);

            return $message;
        });
    }

    /**
     * 
     * 
     * @param int $messageId
     * @param int $userId
     * @return array|null
     */
    public function getAnalysisResult(int $messageId, int $userId): ?array
    {
        $message = $this->messageRepository->findUserMessage(
            messageId: $messageId,
            userId: $userId
        );

        if (!$message) {
            return null;
        }

        if ($message->analysis_status === null || $message->analysis_status === 'pending') {
            return [
                'status' => 'pending',
                'message' => 'في انتظار التحليل...',
            ];
        }

        if ($message->analysis_status === 'processing') {
            return [
                'status' => 'processing',
                'message' => 'جاري التحليل...',
            ];
        }

        if ($message->analysis_status === 'failed') {
            return [
                'status' => 'failed',
                'error' => $message->analysis?->error_message ?? 'حدث خطأ غير متوقع',
            ];
        }

        if ($message->analysis_status === 'completed' && $message->analysis) {
            return [
                'status' => 'completed',
                'analysis' => $message->analysis,
            ];
        }

        return [
            'status' => 'unknown',
            'message' => 'حالة غير معروفة',
        ];
    }

    /**
     * 
     * @param int $messageId
     * @param int $userId
     * @return Message
     */
    public function reanalyze(int $messageId, int $userId): Message
    {
        $message = $this->messageRepository->findUserMessage(
            messageId: $messageId,
            userId: $userId
        );

        if (!$message) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException('الرسالة غير موجودة');
        }

        $this->messageRepository->updateAnalysisStatus($message, 'pending');

        if ($message->analysis) {
            $message->analysis->delete();
        }

        PerformNewsAnalysis::dispatch($message->fresh())
            ->onQueue('analysis');

        return $message->fresh();
    }
}