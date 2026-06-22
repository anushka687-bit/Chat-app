<?php

use App\Models\Chat;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Every chat (private or group) gets its own private channel. Only current
| members of that chat may listen. A user also gets their own private
| channel for account-scoped events (drafts, pin/unpin, chat deletion,
| notifications) that shouldn't be broadcast to anyone else.
|
*/

Broadcast::channel('chat.{chatId}', function (User $user, int $chatId) {
    $chat = Chat::find($chatId);

    if (! $chat) {
        return false;
    }

    return $chat->isMember($user)
        ? ['id' => $user->id, 'profile_name' => $user->profile_name]
        : false;
});

Broadcast::channel('user.{userId}', function (User $user, int $userId) {
    return (int) $user->id === (int) $userId;
});

/*
|--------------------------------------------------------------------------
| Online/offline status (public channel)
|--------------------------------------------------------------------------
|
| UserOnline/UserOffline broadcast on the public channel
| "presence.online-status". Per-user visibility is filtered server-side
| before those events are dispatched; no channel authorization is required.
|
*/
