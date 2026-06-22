<?php

namespace App\Http\Controllers;

use App\Events\MessageReacted;
use App\Models\Message;
use App\Models\MessageReaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReactionController extends Controller
{
    public function store(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();
        abort_unless($message->chat->isMember($user), 403);

        $validated = $request->validate([
            'reaction_type' => ['required', 'in:love,like,laugh,wow,sad,angry'],
        ]);

        // One active reaction per user per message; this updates it if changed.
        MessageReaction::updateOrCreate(
            ['message_id' => $message->id, 'user_id' => $user->id],
            ['reaction_type' => $validated['reaction_type']]
        );

        broadcast_safe(new MessageReacted($message->fresh(), $user->id, $validated['reaction_type']), true);

        return response()->json(['reaction_counts' => $message->fresh()->reactionCounts()]);
    }

    public function destroy(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();

        MessageReaction::where('message_id', $message->id)->where('user_id', $user->id)->delete();

        broadcast_safe(new MessageReacted($message->fresh(), $user->id, null), true);

        return response()->json(['reaction_counts' => $message->fresh()->reactionCounts()]);
    }
}
