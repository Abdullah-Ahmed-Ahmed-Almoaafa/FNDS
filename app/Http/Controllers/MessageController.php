<?php

namespace App\Http\Controllers;

use App\Http\Requests\Message\StoreMessageRequest;
use App\Http\Resources\AnalysisResource;
use App\Http\Resources\MessageResource;
use App\Models\Message;
use App\Services\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class MessageController extends Controller
{
    public function __construct(
        private readonly MessageService $messageService
    ) {}

    public function store(StoreMessageRequest $request, \App\Models\Chat $chat): JsonResponse
    {
        $message = $this->messageService->sendMessage(
            chatId: $chat->id,
            content: $request->validated('content')
        );

        return response()->json([
            'message' => 'تم إرسال الرسالة وجاري التحليل',
            'data' => new MessageResource($message->load('analysis')),
        ], 201);
    }

    public function getAnalysis(int $message): JsonResponse
    {
        // تحميل الرسالة مع علاقة chat للتحقق من الملكية
        $messageModel = Message::with('chat')->findOrFail($message);

        // استخدام Gate بدلاً من authorize المباشر (أكثر أماناً)
        Gate::authorize('viewAnalysis', $messageModel);

        $result = $this->messageService->getAnalysisResult(
            messageId: $messageModel->id,
            userId: auth()->id()
        );

        if (!$result) {
            abort(404, 'الرسالة غير موجودة');
        }

        if ($result['status'] === 'pending' || $result['status'] === 'processing') {
            return response()->json([
                'status' => $result['status'],
                'message' => $result['status'] === 'pending'
                    ? 'في انتظار التحليل...'
                    : 'جاري التحليل...',
            ], 202);
        }

        if ($result['status'] === 'failed') {
            return response()->json([
                'status' => 'failed',
                'message' => 'فشل التحليل',
                'error' => $result['error'] ?? 'حدث خطأ غير متوقع',
            ], 422);
        }

        return response()->json([
            'status' => 'completed',
            'data' => new AnalysisResource($result['analysis']),
        ], 200);
    }

    public function reanalyze(int $message): JsonResponse
    {
        $messageModel = Message::with('chat')->findOrFail($message);

        Gate::authorize('reanalyze', $messageModel);

        $updatedMessage = $this->messageService->reanalyze(
            messageId: $messageModel->id,
            userId: auth()->id()
        );

        return response()->json([
            'message' => 'تم إعادة إرسال التحليل',
            'data' => new MessageResource($updatedMessage),
        ], 201);
    }
}