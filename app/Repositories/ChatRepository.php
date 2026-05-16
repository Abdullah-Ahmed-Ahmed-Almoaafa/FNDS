<?php

namespace App\Repositories;

use App\Models\Chat;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;


class ChatRepository
{
    /**
     * 
     * @param int $userId
     * @param bool $withArchived هل ن Include المؤرشفة؟
     * @param int $limit
     * @return Collection
     */
    public function getUserChats(
        int $userId,
        bool $withArchived = false,
        int $limit = 50
    ): Collection {
        $query = Chat::query()
            ->forUser($userId);

        if (!$withArchived) {
            $query->active();
        }

        return $query
            ->ordered()
            ->limit($limit)
            ->get();
    }

    /**
     * 
     * @param int $chatId
     * @param int $userId
     * @return Chat|null
     */
    public function findUserChat(int $chatId, int $userId): ?Chat
    {
        return Chat::query()
            ->where('id', $chatId)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * 
     * @param int $chatId
     * @param int $userId
     * @return Chat|null
     */
    public function findChatWithMessages(int $chatId, int $userId): ?Chat
    {
        return Chat::query()
            ->where('id', $chatId)
            ->where('user_id', $userId)
            ->with('messages')
            ->first();
    }

    /**
     * 
     * @param array $data
     * @return Chat
     */
    public function create(array $data): Chat
    {
        return Chat::create($data);
    }

    /**
     * 
     * @param Chat $chat
     * @param string|null $title
     * @return bool
     */
    public function updateTitle(Chat $chat, ?string $title): bool
    {
        return $chat->update([
            'title' => $title,
        ]);
    }

    /**
     * 
     * @param Chat $chat
     * @return bool
     */
    public function delete(Chat $chat): bool
    {
        return $chat->delete();
    }

    /**
     * 
     * @param Chat $chat
     * @return bool
     */
    public function togglePin(Chat $chat): bool
    {
        $chat->is_pinned = !$chat->is_pinned;
        return $chat->save();
    }

    /**
     * 
     * @param Chat $chat
     * @return bool
     */
    public function toggleArchive(Chat $chat): bool
    {
        $chat->is_archived = !$chat->is_archived;
        return $chat->save();
    }

    /**
     * 
     * @param Chat $chat
     * @return void
     */
    public function incrementMessageCount(Chat $chat): void
    {
        $chat->increment('message_count');
        $chat->touch('last_message_at');
    }
}