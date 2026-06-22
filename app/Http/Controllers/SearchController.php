<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /** Global search across users (by username/email), chats, and groups. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = trim((string) $request->query('q', ''));

        if ($query === '') {
            return response()->json(['users' => [], 'chats' => []]);
        }

        $users = User::query()
            ->where('id', '!=', $user->id)
            ->where(fn ($q) => $q
                ->whereRaw('LOWER(username) LIKE ?', ['%'.strtolower($query).'%'])
                ->orWhereRaw('LOWER(profile_name) LIKE ?', ['%'.strtolower($query).'%']))
            ->limit(20)
            ->get(['id', 'username', 'profile_name', 'profile_picture'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'username' => $u->username,
                'display_name' => $u->aliasFor($user) ?? $u->profile_name,
                'avatar' => $u->profilePictureUrl(),
            ]);

        $chats = $user->chats()
            ->where(function ($q) use ($query) {
                $q->where('chats.name', 'like', '%'.$query.'%')
                    ->orWhereHas('users', fn ($uq) => $uq->where('profile_name', 'like', '%'.$query.'%'));
            })
            ->limit(20)
            ->get()
            ->map(fn (Chat $c) => [
                'id' => $c->id,
                'type' => $c->type,
                'display_name' => $c->displayNameFor($user),
            ]);

        return response()->json(['users' => $users, 'chats' => $chats]);
    }
}
