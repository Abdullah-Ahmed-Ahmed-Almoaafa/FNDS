<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatResource extends JsonResource
{
    /**
     * 
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->display_title,
            'message_count' => $this->message_count,
            'last_message_preview' => $this->when(
                $request->route()->getName() === 'chats.index',
                $this->last_message_preview
            ),
            'last_message_time' => $this->last_message_time,
            'last_message_at' => $this->last_message_at?->toISOString(),
            'is_pinned' => $this->is_pinned,
            'is_archived' => $this->is_archived,
            'created_at' => $this->created_at->toISOString(),
            
            'messages' => MessageResource::collection(
                $this->whenLoaded('messages')
            ),
        ];
    }
}