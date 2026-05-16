<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    /**
     * التحقق من أن المستخدم يملك المحادثة المرتبطة بالرسالة.
     */
    public function own(User $user, Message $message): bool
    {
        return $user->id === $message->chat?->user_id;
    }

    /**
     * عرض تحليل الرسالة (يتطلب ملكية).
     */
    public function viewAnalysis(User $user, Message $message): bool
    {
        return $this->own($user, $message);
    }

    /**
     * إعادة تحليل الرسالة (يتطلب ملكية).
     */
    public function reanalyze(User $user, Message $message): bool
    {
        return $this->own($user, $message);
    }
}