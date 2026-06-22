<?php

namespace App\Http\Controllers;

use App\Events\DraftUpdated;
use App\Models\Chat;
use App\Models\Draft;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DraftController extends Controller
{
    public function store(Request $request, Chat $chat): JsonResponse
    {
        $user = $request->user();
        abort_unless($chat->isMember($user), 403);

        $validated = $request->validate([
            'draft_content' => ['nullable', 'string', 'max:'.\App\Models\Message::MAX_TEXT_LENGTH],
        ]);

        if (blank($validated['draft_content'] ?? null)) {
            Draft::where('user_id', $user->id)->where('chat_id', $chat->id)->delete();
            broadcast_safe(new DraftUpdated($user->id, $chat->id, null), true);

            return response()->json(['cleared' => true]);
        }

        Draft::updateOrCreate(
            ['user_id' => $user->id, 'chat_id' => $chat->id],
            ['draft_content' => $validated['draft_content']]
        );

        broadcast_safe(new DraftUpdated($user->id, $chat->id, $validated['draft_content']), true);

        return response()->json(['saved' => true]);
    }

    public function destroy(Request $request, Chat $chat): JsonResponse
    {
        $user = $request->user();

        Draft::where('user_id', $user->id)->where('chat_id', $chat->id)->delete();
        broadcast_safe(new DraftUpdated($user->id, $chat->id, null), true);

        return response()->json(['cleared' => true]);
    }
}
