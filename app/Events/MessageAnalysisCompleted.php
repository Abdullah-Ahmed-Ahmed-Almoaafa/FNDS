<?php

namespace App\Events;

use App\Models\Analysis;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageAnalysisCompleted implements ShouldBroadcast
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param int $messageId
     * @param int $chatId
     * @param Analysis|null $analysis
     * @param string|null $error
     */
    public function __construct(
        public int $messageId,
        public int $chatId,
        public ?Analysis $analysis = null,
        public ?string $error = null,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.' . $this->chatId),
        ];
    }

    public function broadcastWith(): array
    {
        if ($this->error) {
            return [
                'message_id' => $this->messageId,
                'status' => 'failed',
                'error' => $this->error,
            ];
        }

        return [
            'message_id' => $this->messageId,
            'status' => 'completed',
            'analysis' => [
                'verdict' => [
                    'status' => $this->analysis->status,
                    'status_en' => $this->analysis->status_en,
                    'confidence' => (float) $this->analysis->confidence,
                    'confidence_label' => $this->analysis->confidence_label,
                    'color' => $this->analysis->status_color,
                    'icon' => $this->analysis->status_icon,
                ],
                'sources_summary' => [
                    'total' => $this->analysis->sources_count,
                    'supporting' => $this->analysis->supporting_count,
                    'contradicting' => $this->analysis->contradicting_count,
                    'neutral' => $this->analysis->neutral_count,
                ],
                'processing_time_ms' => $this->analysis->processing_time_ms,
            ],
        ];
    }

    public function broadcastAs(): string
    {
        return 'analysis.completed';
    }
}