<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ImageCompressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, ImageCompressionService $images): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'profile_name' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:500'],
            'profile_picture' => ['nullable', 'image', 'max:10240'],
            'profile_picture_privacy' => ['required', 'in:everyone,contacts_only,nobody'],
            'bio_privacy' => ['required', 'in:everyone,contacts_only,nobody'],
            'online_privacy' => ['required', 'in:everyone,contacts_only,nobody'],
            'online_status_visible' => ['required', 'boolean'],
        ]);

        if ($request->hasFile('profile_picture')) {
            $images->deleteIfExists($user->profile_picture);
            $validated['profile_picture'] = $images->storeAvatar(
                $request->file('profile_picture'),
                'profile_pictures'
            );
        }

        $user->update($validated);

        return back()->with('status', 'profile-updated');
    }

    public function updateTheme(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme_preference' => ['required', 'in:light,dark'],
        ]);

        $request->user()->update($validated);

        return back();
    }

    /**
     * View another user's public profile, respecting their privacy settings
     * relative to the current viewer (contacts-only is determined by
     * whether the viewer shares any chat with the target user — ChitChat
     * has no separate "friends" concept beyond shared chats/contacts).
     */
    public function show(Request $request, User $user): View
    {
        $viewer = $request->user();
        $isContact = $viewer->id === $user->id || $this->areContacts($viewer, $user);

        return view('profile.show', [
            'targetUser' => $user,
            'canSeeAvatar' => $this->isVisible($user->profile_picture_privacy, $viewer, $user, $isContact),
            'canSeeBio' => $this->isVisible($user->bio_privacy, $viewer, $user, $isContact),
            'canSeeOnline' => $user->online_status_visible
                && $this->isVisible($user->online_privacy, $viewer, $user, $isContact),
            'alias' => $user->aliasFor($viewer),
        ]);
    }

    protected function areContacts(User $a, User $b): bool
    {
        return \App\Models\Chat::query()
            ->whereHas('users', fn ($q) => $q->where('users.id', $a->id))
            ->whereHas('users', fn ($q) => $q->where('users.id', $b->id))
            ->exists();
    }

    protected function isVisible(string $privacy, User $viewer, User $owner, bool $isContact): bool
    {
        if ($viewer->id === $owner->id) {
            return true;
        }

        return match ($privacy) {
            'everyone' => true,
            'contacts_only' => $isContact,
            'nobody' => false,
            default => false,
        };
    }
}
