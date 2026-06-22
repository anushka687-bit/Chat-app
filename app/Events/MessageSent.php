<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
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
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        $this->message->loadMissing(['sender', 'images', 'replyTo.sender', 'forwardedFrom']);

        return [
            'id' => $this->message->id,
            'chat_id' => $this->message->chat_id,
            'sender_id' => $this->message->sender_id,
            'sender_name' => $this->message->senderDisplayName(),
            'sender_avatar' => $this->message->sender?->profilePictureUrl(),
            'message_type' => $this->message->message_type,
            'message_content' => $this->message->message_content,
            'images' => $this->message->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => $img->url(),
                'width' => $img->width,
                'height' => $img->height,
            ]),
            'reply_to_message_id' => $this->message->reply_to_message_id,
            'reply_preview' => $this->message->replyTo ? [
                'sender_name' => $this->message->replyTo->senderDisplayName(),
                'snippet' => str($this->message->replyTo->message_content)->limit(80)->toString(),
            ] : null,
            'forwarded' => $this->message->forwarded_from_message_id !== null,
            'created_at' => $this->message->created_at->toIso8601String(),
        ];
    }
}
