<?php

namespace App\Events;

use App\Models\Chat;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MemberAdded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Chat $chat,
        public User $member,
        public ?User $addedBy = null,
    ) {
        //
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.'.$this->chat->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'group.member-added';
    }

    public function broadcastWith(): array
    {
        return [
            'chat_id' => $this->chat->id,
            'member' => [
                'id' => $this->member->id,
                'profile_name' => $this->member->profile_name,
                'profile_picture' => $this->member->profilePictureUrl(),
            ],
            'added_by' => $this->addedBy?->id,
        ];
    }
}
