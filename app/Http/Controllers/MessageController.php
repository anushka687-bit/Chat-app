<?php

namespace App\Http\Controllers;

use App\Events\MessageDeleted;
use App\Events\MessageEdited;
use App\Events\MessageForwarded;
use App\Events\MessageRead as MessageReadEvent;
use App\Events\MessageSent;
use App\Models\Chat;
use App\Models\Draft;
use App\Models\Message;
use App\Models\MessageRead;
use App\Services\ImageCompressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    public function store(Request $request, Chat $chat, ImageCompressionService $images): JsonResponse
    {
        $user = $request->user();
        abort_unless($chat->isMember($user), 403);

        if ($chat->isPrivate()) {
            $other = $chat->otherParticipant($user);
            abort_if($other && ($user->hasBlocked($other) || $user->isBlockedBy($other)), 403, 'You cannot message this user.');
        }

        $validated = $request->validate([
            'message_content' => ['nullable', 'string', 'max:'.Message::MAX_TEXT_LENGTH, 'required_without:images'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'max:10240'],
            'reply_to_message_id' => ['nullable', 'integer', 'exists:messages,id'],
        ]);

        $message = DB::transaction(function () use ($validated, $chat, $user, $request, $images) {
            $message = Message::create([
                'chat_id' => $chat->id,
                'sender_id' => $user->id,
                'message_type' => $request->hasFile('images') ? 'image' : 'text',
                'message_content' => $validated['message_content'] ?? null,
                'reply_to_message_id' => $validated['reply_to_message_id'] ?? null,
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    if (! $images->isValid($file)) {
                        continue;
                    }
                    $message->images()->create($images->storeMessageImage($file));
                }
            }

            $chat->update(['last_message_id' => $message->id]);

            // Seed delivery rows for all other current members.
            $otherMemberIds = $chat->members()->where('user_id', '!=', $user->id)->pluck('user_id');
            foreach ($otherMemberIds as $memberId) {
                MessageRead::create([
                    'message_id' => $message->id,
                    'user_id' => $memberId,
                    'delivered_at' => now(),
                ]);
            }

            return $message;
        });

        // Clear the sender's draft for this chat now that the message was sent.
        Draft::where('user_id', $user->id)->where('chat_id', $chat->id)->delete();

        broadcast_safe(new MessageSent($message), true);

        return response()->json(['message' => $this->formatMessage($message, $user)], 201);
    }

    public function update(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();
        abort_unless($message->canBeEditedBy($user), 403, 'This message can no longer be edited.');

        $validated = $request->validate([
            'message_content' => ['required', 'string', 'max:'.Message::MAX_TEXT_LENGTH],
        ]);

        $message->update([
            'message_content' => $validated['message_content'],
            'edited' => true,
            'edited_at' => now(),
        ]);

        if ($message->wasChanged()) {
            broadcast_safe(new MessageEdited($message), true);
        }

        return response()->json(['message' => $this->formatMessage($message, $user)]);
    }

    /**
     * "Delete For Me" vs "Delete For Everyone" per SRS section 21.
     * - "everyone": sender (or group admin) permanently deletes the message
     *   and all related data for all participants.
     * - "me": only hides the message from the requesting user's own view;
     *   it remains fully intact for every other participant. Tracked via
     *   the message_hidden_for_user table rather than mutating the message.
     */
    public function destroy(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();
        $scope = $request->validate(['scope' => ['required', 'in:me,everyone']])['scope'];

        if ($scope === 'everyone') {
            abort_unless($message->canBeDeletedBy($user), 403);

            $chatId = $message->chat_id;
            $messageId = $message->id;

            DB::transaction(function () use ($message) {
                $message->reactions()->delete();
                $message->reads()->delete();
                $message->images()->each(function ($img) {
                    app(ImageCompressionService::class)->deleteIfExists($img->image_path);
                });
                $message->images()->delete();
                $message->delete();
            });

            broadcast_safe(new MessageDeleted($messageId, $chatId), true);

            return response()->json(['scope' => 'everyone', 'message_id' => $messageId]);
        }

        // "Delete for me": no DB row is removed (other participants must
        // still see it); the client simply stops rendering this id for $user.
        // We record this lightweight preference so it persists across reloads.
        DB::table('message_hidden_for_user')->updateOrInsert(
            ['message_id' => $message->id, 'user_id' => $user->id],
            ['hidden_at' => now()]
        );

        return response()->json(['scope' => 'me', 'message_id' => $message->id]);
    }

    public function forward(Request $request, Message $message, ImageCompressionService $images): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'chat_ids' => ['required', 'array', 'min:1'],
            'chat_ids.*' => ['integer', 'exists:chats,id'],
        ]);

        $forwarded = [];

        foreach ($validated['chat_ids'] as $chatId) {
            $targetChat = Chat::find($chatId);
            if (! $targetChat || ! $targetChat->isMember($user)) {
                continue;
            }

            $new = Message::create([
                'chat_id' => $targetChat->id,
                'sender_id' => $user->id,
                'message_type' => $message->message_type,
                'message_content' => $message->message_content,
                'forwarded_from_message_id' => $message->id,
            ]);

            foreach ($message->images as $img) {
                $copied = $images->copyMessageImage($img->image_path);
                $new->images()->create([
                    'image_path' => $copied['image_path'],
                    'original_filename' => $img->original_filename,
                    'file_size' => $copied['file_size'],
                    'width' => $img->width,
                    'height' => $img->height,
                    'mime_type' => $img->mime_type,
                ]);
            }

            $targetChat->update(['last_message_id' => $new->id]);
            broadcast_safe(new MessageForwarded($new), true);
            $forwarded[] = $new->id;
        }

        return response()->json(['forwarded_message_ids' => $forwarded]);
    }

    /** Marks messages as seen when the user views/opens a chat. */
    public function markSeen(Request $request, Chat $chat): JsonResponse
    {
        $user = $request->user();
        abort_unless($chat->isMember($user), 403);

        $messageIds = MessageRead::where('user_id', $user->id)
            ->whereNull('seen_at')
            ->whereIn('message_id', $chat->messages()->pluck('id'))
            ->pluck('message_id');

        if ($messageIds->isNotEmpty()) {
            MessageRead::where('user_id', $user->id)
                ->whereIn('message_id', $messageIds)
                ->update(['seen_at' => now()]);

            broadcast_safe(new MessageReadEvent($chat->id, $user->id, $messageIds->toArray(), 'seen'), true);
        }

        return response()->json(['marked' => $messageIds->values()]);
    }

    public function search(Request $request, Chat $chat): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:1']]);

        abort_unless($chat->isMember($request->user()), 403);

        $results = $chat->messages()
            ->where('message_type', 'text')
            ->where('message_content', 'like', '%'.$validated['q'].'%')
            ->with('sender')
            ->latest()
            ->limit(50)
            ->get();

        return response()->json([
            'results' => $results->map(fn ($m) => $this->formatMessage($m, $request->user())),
        ]);
    }

    protected function formatMessage(Message $message, $viewer): array
    {
        $message->loadMissing(['sender', 'images', 'reactions', 'replyTo.sender']);

        return [
            'id' => $message->id,
            'chat_id' => $message->chat_id,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->senderDisplayName(),
            'message_type' => $message->message_type,
            'message_content' => $message->message_content,
            'images' => $message->images->map(fn ($i) => ['id' => $i->id, 'url' => $i->url()]),
            'edited' => $message->edited,
            'reply_to_message_id' => $message->reply_to_message_id,
            'forwarded' => $message->forwarded_from_message_id !== null,
            'reaction_counts' => $message->reactionCounts(),
            'read_status' => $message->readStatusFor($viewer),
            'created_at' => $message->created_at->toIso8601String(),
        ];
    }
}
