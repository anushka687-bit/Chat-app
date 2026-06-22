<?php

namespace App\Http\Controllers;

use App\Models\BlockedUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlockController extends Controller
{
    public function index(Request $request): View
    {
        return view('profile.blocked', [
            'blocked' => $request->user()->blockedUsers()->with('blocked')->get(),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $blocker = $request->user();
        abort_if($blocker->id === $user->id, 422, 'You cannot block yourself.');

        BlockedUser::firstOrCreate([
            'blocker_id' => $blocker->id,
            'blocked_user_id' => $user->id,
        ], ['created_at' => now()]);

        return back()->with('status', 'user-blocked');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        BlockedUser::where('blocker_id', $request->user()->id)
            ->where('blocked_user_id', $user->id)
            ->delete();

        return back()->with('status', 'user-unblocked');
    }
}
