<?php

namespace App\Http\Controllers;

use App\Events\AdminDemoted;
use App\Events\AdminPromoted;
use App\Events\GroupDeleted;
use App\Events\MemberAdded;
use App\Events\MemberRemoved;
use App\Models\Chat;
use App\Models\ChatMember;
use App\Models\GroupInvite;
use App\Models\User;
use App\Services\ImageCompressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function create(): View
    {
        return view('groups.create');
    }

    public function store(Request $request, ImageCompressionService $images): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:10240'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $chat = DB::transaction(function () use ($validated, $user, $request, $images) {
            $chat = Chat::create([
                'type' => 'group',
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'created_by' => $user->id,
            ]);

            if ($request->hasFile('image')) {
                $chat->update(['image' => $images->storeAvatar($request->file('image'), 'group_pictures')]);
            }

            ChatMember::create([
                'chat_id' => $chat->id,
                'user_id' => $user->id,
                'role' => 'admin',
                'joined_at' => now(),
            ]);

            foreach (array_unique($validated['member_ids'] ?? []) as $memberId) {
                if ((int) $memberId === $user->id) {
                    continue;
                }
                ChatMember::create([
                    'chat_id' => $chat->id,
                    'user_id' => $memberId,
                    'role' => 'member',
                    'joined_at' => now(),
                ]);
            }

            return $chat;
        });

        return redirect()->route('chat.show', $chat);
    }

    public function update(Request $request, Chat $chat): RedirectResponse
    {
        $user = $request->user();
        abort_unless($chat->isGroup() && $chat->isAdmin($user), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $chat->update($validated);

        return back()->with('status', 'group-updated');
    }

    public function updateImage(Request $request, Chat $chat, ImageCompressionService $images): RedirectResponse
    {
        $user = $request->user();
        abort_unless($chat->isGroup() && $chat->isAdmin($user), 403);

        $request->validate(['image' => ['required', 'image', 'max:10240']]);

        $images->deleteIfExists($chat->image);
        $chat->update(['image' => $images->storeAvatar($request->file('image'), 'group_pictures')]);

        return back()->with('status', 'group-image-updated');
    }

    public function addMember(Request $request, Chat $chat, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($chat->isGroup() && $chat->isAdmin($actor), 403);
        abort_if($chat->isMember($user), 422, 'User is already a member.');

        ChatMember::create([
            'chat_id' => $chat->id,
            'user_id' => $user->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);

        broadcast_safe(new MemberAdded($chat, $user, $actor), true);

        return back()->with('status', 'member-added');
    }

    /**
     * Removes a member. If the removed member was the group's only admin,
     * the oldest remaining member is automatically promoted (SRS section 14).
     */
    public function removeMember(Request $request, Chat $chat, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($chat->isGroup() && $chat->isAdmin($actor), 403);

        $this->removeMemberAndHandleAdminTransfer($chat, $user, $actor);

        return back()->with('status', 'member-removed');
    }

    /** A member leaving the group themselves goes through the same admin-transfer logic. */
    public function leave(Request $request, Chat $chat): RedirectResponse
    {
        $user = $request->user();
        abort_unless($chat->isGroup() && $chat->isMember($user), 403);

        $this->removeMemberAndHandleAdminTransfer($chat, $user, $user);

        return redirect()->route('chat.index');
    }

    protected function removeMemberAndHandleAdminTransfer(Chat $chat, User $user, User $actor): void
    {
        $wasAdmin = $chat->isAdmin($user);

        DB::transaction(function () use ($chat, $user) {
            $chat->members()->where('user_id', $user->id)->delete();
        });

        broadcast_safe(new MemberRemoved($chat->id, $user->id, $actor->id), true);

        if ($wasAdmin && $chat->members()->where('role', 'admin')->doesntExist()) {
            $oldestMember = $chat->members()->orderBy('joined_at')->first();

            if ($oldestMember) {
                $oldestMember->update(['role' => 'admin']);
                broadcast_safe(new AdminPromoted($chat->id, $oldestMember->user_id, automatic: true), true);
            }
        }
    }

    public function promoteAdmin(Request $request, Chat $chat, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($chat->isGroup() && $chat->isAdmin($actor), 403);

        $chat->members()->where('user_id', $user->id)->update(['role' => 'admin']);

        broadcast_safe(new AdminPromoted($chat->id, $user->id), true);

        return back()->with('status', 'admin-promoted');
    }

    public function demoteAdmin(Request $request, Chat $chat, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($chat->isGroup() && $chat->isAdmin($actor), 403);

        // Guarantee at least one admin remains; block demoting the last one.
        $adminCount = $chat->members()->where('role', 'admin')->count();
        abort_if($adminCount <= 1, 422, 'A group must always have at least one admin.');

        $chat->members()->where('user_id', $user->id)->update(['role' => 'member']);

        broadcast_safe(new AdminDemoted($chat->id, $user->id), true);

        return back()->with('status', 'admin-demoted');
    }

    public function createInvite(Request $request, Chat $chat): RedirectResponse
    {
        $user = $request->user();
        abort_unless($chat->isGroup() && $chat->isAdmin($user), 403);

        $invite = GroupInvite::create([
            'chat_id' => $chat->id,
            'invite_token' => GroupInvite::generateToken(),
            'created_by' => $user->id,
            'expires_at' => $request->input('expires_in_days')
                ? now()->addDays((int) $request->input('expires_in_days'))
                : null,
            'created_at' => now(),
        ]);

        return back()->with('invite_url', $invite->inviteUrl());
    }

    /** Joining via invite link adds the user immediately; no approval required (SRS section 11). */
    public function join(Request $request, string $token): RedirectResponse
    {
        $user = $request->user();
        $invite = GroupInvite::where('invite_token', $token)->firstOrFail();

        abort_if($invite->isExpired(), 410, 'This invite link has expired.');

        $chat = $invite->chat;

        if (! $chat->isMember($user)) {
            ChatMember::create([
                'chat_id' => $chat->id,
                'user_id' => $user->id,
                'role' => 'member',
                'joined_at' => now(),
            ]);

            broadcast_safe(new MemberAdded($chat, $user), true);
        }

        return redirect()->route('chat.show', $chat);
    }

    /**
     * Group deletion requires the admin to be the sole remaining member
     * (SRS section 15 / Final Spec section 11's required workflow).
     */
    public function destroy(Request $request, Chat $chat): RedirectResponse
    {
        $user = $request->user();
        abort_unless($chat->isGroup() && $chat->isAdmin($user), 403);

        $memberCount = $chat->members()->count();
        abort_if($memberCount > 1, 422, 'Remove all other members before deleting the group.');

        broadcast_safe(new GroupDeleted($chat->id));

        app(ImageCompressionService::class)->deleteIfExists($chat->image, 'public');
        foreach ($chat->messages as $message) {
            foreach ($message->images as $img) {
                app(ImageCompressionService::class)->deleteIfExists($img->image_path);
            }
        }

        $chat->delete(); // cascades messages, reactions, reads, drafts, invites

        return redirect()->route('chat.index');
    }
}
