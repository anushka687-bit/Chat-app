<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatPinned implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Pinning is per-user, so this only broadcasts to that user's own
     * private channel (keeps other devices/tabs for the same user in sync).
     */
    public function __construct(
        public int $userId,
        public int $chatId,
        public bool $pinned,
    ) {
        //
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.'.$this->userId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'chat.pinned';
    }

    public function broadcastWith(): array
    {
        return [
            'chat_id' => $this->chatId,
            'pinned' => $this->pinned,
        ];
    }
}
