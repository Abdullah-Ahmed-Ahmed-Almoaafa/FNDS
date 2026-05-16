<?php

namespace App\Http\Controllers;

use App\Http\Requests\Chat\StoreChatRequest;
use App\Http\Resources\ChatResource;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function __construct(
        private readonly ChatService $chatService
    ) {}

    public function index(): Response
    {
        $chats = $this->chatService->getUserChats(
            userId: auth()->id(),
            withMessages: false,
            limit: 50
        );

        return Inertia::render('Chats/Index', [
            'chats' => ChatResource::collection($chats),
        ]);
    }

    public function show(int $chat): Response
    {
        $chat = $this->chatService->getChatWithMessages(
            chatId: $chat,
            userId: auth()->id()
        );

        if (!$chat) {
            abort(404, 'المحادثة غير موجودة');
        }

        return Inertia::render('Chats/Show', [
            'chat' => new ChatResource($chat->load('messages.analysis')),
        ]);
    }

    public function store(StoreChatRequest $request): RedirectResponse|JsonResponse
    {
        $chat = $this->chatService->createChat(
            userId: auth()->id(),
            title: $request->validated('title') ?? 'محادثة جديدة'
        );

        if ($request->wantsJson()) {
            return response()->json([
                'chat' => new ChatResource($chat),
                'redirect_url' => route('chats.show', $chat->id)
            ], 201);
        }

        return redirect()->route('chats.show', $chat->id);
    }

    public function update(Request $request, int $chat): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        $this->chatService->updateChatTitle(
            chatId: $chat,
            userId: auth()->id(),
            title: $validated['title']
        );

        return response()->json([
            'message' => 'تم تحديث العنوان بنجاح',
        ]);
    }

    public function delete(int $chat): JsonResponse
    {
        $this->chatService->deleteChat(
            chatId: $chat,
            userId: auth()->id()
        );

        return response()->json([
            'message' => 'تم حذف المحادثة بنجاح',
        ]);
    }

    public function togglePin(int $chat): JsonResponse
    {
        $isPinned = $this->chatService->togglePin(
            chatId: $chat,
            userId: auth()->id()
        );

        return response()->json([
            'message' => $isPinned ? 'تم تثبيت المحادثة' : 'تم إلغاء التثبيت',
            'is_pinned' => $isPinned,
        ]);
    }

    public function toggleArchive(int $chat): JsonResponse
    {
        $isArchived = $this->chatService->toggleArchive(
            chatId: $chat,
            userId: auth()->id()
        );

        return response()->json([
            'message' => $isArchived ? 'تم أرشفة المحادثة' : 'تم استعادة المحادثة',
            'is_archived' => $isArchived,
        ]);
    }
}