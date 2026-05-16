<?php

namespace App\Repositories;

use App\Models\Message;


class MessageRepository
{
    /**
     * 
     * @param array $data
     * @return Message
     */
    public function create(array $data): Message
    {
        return Message::create($data);
    }

    /**
     * 
     * @param int $messageId
     * @param int $userId
     * @return Message|null
     */
    public function findUserMessage(int $messageId, int $userId): ?Message
    {
        return Message::query()
            ->where('id', $messageId)
            ->whereHas('chat', fn($q) => $q->where('user_id', $userId))
            ->with('analysis.sources')
            ->first();
    }

    /**
     * 
     * @param Message $message
     * @param string $status
     * @return bool
     */
    public function updateAnalysisStatus(Message $message, string $status): bool
    {
        return $message->update([
            'analysis_status' => $status,
        ]);
    }
}