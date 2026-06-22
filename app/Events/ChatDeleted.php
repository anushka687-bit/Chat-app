<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatDeleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Fired both for a single-user "delete for me" (broadcast to that user's
     * own channel only) and for the permanent removal once both private-chat
     * participants have deleted (handled by the caller broadcasting to both).
     */
    public function __construct(
        public int $userId,
        public int $chatId,
        public bool $permanentlyRemoved = false,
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
        return 'chat.deleted';
    }

    public function broadcastWith(): array
    {
        return [
            'chat_id' => $this->chatId,
            'permanently_removed' => $this->permanentlyRemoved,
        ];
    }
}
