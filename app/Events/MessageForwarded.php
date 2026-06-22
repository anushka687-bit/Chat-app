<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageForwarded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Message $message)
    {
        //
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.'.$this->message->chat_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.forwarded';
    }

    public function broadcastWith(): array
    {
        $this->message->loadMissing(['sender', 'images', 'forwardedFrom.sender']);

        return [
            'id' => $this->message->id,
            'chat_id' => $this->message->chat_id,
            'sender_id' => $this->message->sender_id,
            'sender_name' => $this->message->senderDisplayName(),
            'message_type' => $this->message->message_type,
            'message_content' => $this->message->message_content,
            'images' => $this->message->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => $img->url(),
            ]),
            'forwarded' => true,
            'created_at' => $this->message->created_at->toIso8601String(),
        ];
    }
}
