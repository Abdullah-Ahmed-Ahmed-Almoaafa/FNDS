<?php

namespace App\Policies;

use App\Models\Chat;
use App\Models\User;


class ChatPolicy
{

    public function own(User $user, Chat $chat): bool
    {
        return $user->id === $chat->user_id;
    }


    public function update(User $user, Chat $chat): bool
    {
        return $this->own($user, $chat);
    }

    public function delete(User $user, Chat $chat): bool
    {
        return $this->own($user, $chat);
    }
}