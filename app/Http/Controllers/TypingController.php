<?php

namespace App\Http\Controllers;

use App\Events\UserStoppedTyping;
use App\Events\UserTyping;
use App\Models\Chat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TypingController extends Controller
{
    public function start(Request $request, Chat $chat): JsonResponse
    {
        $user = $request->user();
        abort_unless($chat->isMember($user), 403);

        broadcast_safe(new UserTyping($user, $chat->id), true);

        return response()->json(['status' => 'ok']);
    }

    public function stop(Request $request, Chat $chat): JsonResponse
    {
        $user = $request->user();
        abort_unless($chat->isMember($user), 403);

        broadcast_safe(new UserStoppedTyping($user, $chat->id), true);

        return response()->json(['status' => 'ok']);
    }
}
