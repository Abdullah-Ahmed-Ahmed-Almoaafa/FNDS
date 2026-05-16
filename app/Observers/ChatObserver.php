<?php

namespace App\Observers;

use App\Models\Chat;

class ChatObserver
{

    public function creating(Chat $chat): void
    {
        $chat->message_count = $chat->message_count ?? 0;
        $chat->is_pinned = $chat->is_pinned ?? false;
        $chat->is_archived = $chat->is_archived ?? false;
    }
}