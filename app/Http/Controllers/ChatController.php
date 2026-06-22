<?php

namespace App\Http\Controllers;

use App\Events\ChatDeleted;
use App\Events\ChatPinned;
use App\Models\Chat;
use App\Models\ChatDeletion;
use App\Models\ChatMember;
use App\Models\PinnedChat;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChatController extends Controller
{
    /** Main desktop view: sidebar + (optionally) an open conversation. */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('chat.index', [
            'chats' => $this->sidebarChats($user),
            'activeChat' => null,
        ]);
    }

    public function show(Request $request, Chat $chat): View
    {
        $user = $request->user();
        abort_unless($chat->isMember($user), 403);

        $chat->load('members');

        // Messages visible to this member: only those sent after they joined
        // (protects group privacy for new members per SRS section 12).
        $membership = $chat->members()->where('user_id', $user->id)->first();

        $hiddenMessageIds = DB::table('message_hidden_for_user')
            ->where('user_id', $user->id)
            ->pluck('message_id');

        $messages = $chat->messages()
            ->with(['sender', 'images', 'reactions.user', 'replyTo.sender', 'forwardedFrom.sender', 'reads'])
            ->where('created_at', '>=', $membership->joined_at)
            ->whereNotIn('id', $hiddenMessageIds)
            ->orderBy('created_at')
            ->paginate(50);

        $draft = $user->drafts()->where('chat_id', $chat->id)->value('draft_content');

        return view('chat.index', [
            'chats' => $this->sidebarChats($user),
            'activeChat' => $chat,
            'messages' => $messages,
            'draft' => $draft,
            'otherParticipant' => $chat->isPrivate() ? $chat->otherParticipant($user) : null,
            'isAdmin' => $chat->isGroup() ? $chat->isAdmin($user) : false,
        ]);
    }

    /** Builds the left-sidebar chat list: pinned first, then by last activity. */
    protected function sidebarChats(User $user)
    {
        $deletedChatIds = ChatDeletion::where('user_id', $user->id)->pluck('chat_id');
        $pinnedChatIds = PinnedChat::where('user_id', $user->id)->pluck('chat_id')->toArray();

        return $user->chats()
            ->whereNotIn('chats.id', $deletedChatIds)
            ->with(['lastMessage.sender', 'users' => fn ($q) => $q->where('users.id', '!=', $user->id)])
            ->get()
            ->map(function (Chat $chat) use ($user, $pinnedChatIds) {
                $chat->is_pinned_for_viewer = in_array($chat->id, $pinnedChatIds, true);
                $chat->display_name = $chat->displayNameFor($user);
                $chat->draft_preview = $user->drafts()->where('chat_id', $chat->id)->value('draft_content');

                return $chat;
            })
            ->sortByDesc(fn (Chat $chat) => [$chat->is_pinned_for_viewer, $chat->lastMessage?->created_at ?? $chat->created_at])
            ->values();
    }

    /** "Start Chat" — finds or creates a private chat with the target user. */
    public function startPrivate(Request $request, User $user): RedirectResponse
    {
        $current = $request->user();

        abort_if($current->id === $user->id, 422, 'You cannot start a chat with yourself.');
        abort_if($current->hasBlocked($user) || $current->isBlockedBy($user), 403, 'This conversation is unavailable.');

        $existing = Chat::where('type', 'private')
            ->whereHas('users', fn ($q) => $q->where('users.id', $current->id))
            ->whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->first();

        if ($existing) {
            // Re-opening a chat either party had deleted restores visibility for that party.
            ChatDeletion::where('chat_id', $existing->id)->where('user_id', $current->id)->delete();

            return redirect()->route('chat.show', $existing);
        }

        $chat = DB::transaction(function () use ($current, $user) {
            $chat = Chat::create(['type' => 'private', 'created_by' => $current->id]);

            foreach ([$current, $user] as $member) {
                ChatMember::create([
                    'chat_id' => $chat->id,
                    'user_id' => $member->id,
                    'role' => 'member',
                    'joined_at' => now(),
                ]);
            }

            return $chat;
        });

        return redirect()->route('chat.show', $chat);
    }

    public function togglePin(Request $request, Chat $chat): RedirectResponse
    {
        $user = $request->user();
        abort_unless($chat->isMember($user), 403);

        $pin = PinnedChat::where('user_id', $user->id)->where('chat_id', $chat->id)->first();

        if ($pin) {
            $pin->delete();
            $pinned = false;
        } else {
            PinnedChat::create(['user_id' => $user->id, 'chat_id' => $chat->id, 'pinned_at' => now()]);
            $pinned = true;
        }

        broadcast_safe(new ChatPinned($user->id, $chat->id, $pinned), true);

        return back();
    }

    /**
     * "Delete chat" for the requesting user only. If this is a private chat
     * and the other participant has also deleted it, the chat and all its
     * data are permanently removed (per SRS section 27 / Final Spec section 11).
     */
    public function destroy(Request $request, Chat $chat): RedirectResponse
    {
        $user = $request->user();
        abort_unless($chat->isMember($user), 403);

        ChatDeletion::updateOrCreate(
            ['user_id' => $user->id, 'chat_id' => $chat->id],
            ['deleted_at' => now()]
        );

        broadcast_safe(new ChatDeleted($user->id, $chat->id, false));

        if ($chat->isPrivate()) {
            $otherParticipant = $chat->otherParticipant($user);
            $otherHasDeleted = $otherParticipant && ChatDeletion::where('chat_id', $chat->id)
                ->where('user_id', $otherParticipant->id)
                ->exists();

            if ($otherHasDeleted) {
                broadcast_safe(new ChatDeleted($user->id, $chat->id, true));
                if ($otherParticipant) {
                    broadcast_safe(new ChatDeleted($otherParticipant->id, $chat->id, true));
                }
                $chat->delete(); // cascades: messages, reactions, drafts, reads, etc.
            }
        }

        return redirect()->route('chat.index');
    }
}
