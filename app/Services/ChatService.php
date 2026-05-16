<?php

namespace App\Services;

use App\Models\Chat;
use App\Repositories\ChatRepository;
use Illuminate\Database\Eloquent\Collection;

class ChatService
{
    /**
     */
    public function __construct(
        private readonly ChatRepository $chatRepository
    ) {}

    /**
     * 
     * @param int $userId
     * @param bool $withMessages
     * @param int $limit
     * @return Collection
     */
    public function getUserChats(
        int $userId,
        bool $withMessages = false,
        int $limit = 50
    ): Collection {
        return $this->chatRepository->getUserChats(
            userId: $userId,
            withArchived: false,
            limit: $limit
        );
    }

    /**
     * 
     * @param int $chatId
     * @param int $userId
     * @return Chat|null
     */
    public function getChatWithMessages(int $chatId, int $userId): ?Chat
    {
        return $this->chatRepository->findChatWithMessages(
            chatId: $chatId,
            userId: $userId
        );
    }

    /**
     * 
     * @param int $userId
     * @param string|null $title
     * @return Chat
     */
    public function createChat(int $userId, ?string $title = null): Chat
    {
        return $this->chatRepository->create([
            'user_id' => $userId,
            'title' => $title,
            'message_count' => 0,
        ]);
    }

    /**
     * 
     * @param int $chatId
     * @param int $userId
     * @param string|null $title
     * @return void
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function updateChatTitle(
        int $chatId,
        int $userId,
        ?string $title
    ): void {
        $chat = $this->findAndVerifyChat($chatId, $userId);
        
        $this->chatRepository->updateTitle($chat, $title);
    }

    /**
     * 
     * @param int $chatId
     * @param int $userId
     * @return void
     */
    public function deleteChat(int $chatId, int $userId): void
    {
        $chat = $this->findAndVerifyChat($chatId, $userId);
        
        $this->chatRepository->delete($chat);
    }

    /**
     * 
     * @param int $chatId
     * @param int $userId
     * @return bool
     */
    public function togglePin(int $chatId, int $userId): bool
    {
        $chat = $this->findAndVerifyChat($chatId, $userId);
        
        return $this->chatRepository->togglePin($chat);
    }

    /**
     * 
     * @param int $chatId
     * @param int $userId
     * @return bool
     */
    public function toggleArchive(int $chatId, int $userId): bool
    {
        $chat = $this->findAndVerifyChat($chatId, $userId);
        
        return $this->chatRepository->toggleArchive($chat);
    }

    /**
     * 
     * @param Chat $chat
     * @return void
     */
    public function refreshChatStats(Chat $chat): void
    {
        $this->chatRepository->incrementMessageCount($chat);
    }

    /**
     * 
     * @param string $content
     * @return string
     */
    public function generateTitleFromContent(string $content): string
    {
        $text = strip_tags($content);
        $text = preg_replace('/\s+/', ' ', trim($text));
        
        if (mb_strlen($text) <= 50) {
            return $text;
        }

        return mb_substr($text, 0, 50) . '...';
    }

    /**
     * 
     * @param int $chatId
     * @param int $userId
     * @return Chat
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    private function findAndVerifyChat(int $chatId, int $userId): Chat
    {
        $chat = $this->chatRepository->findUserChat($chatId, $userId);

        if (!$chat) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException(
                'المحادثة غير موجودة أو لا تملك صلاحية الوصول'
            );
        }

        return $chat;
    }
}