<?php

namespace App\Http\Controllers;

use App\Models\ContactAlias;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactAliasController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'alias_name' => ['required', 'string', 'max:255'],
        ]);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['alias_name' => 'You cannot set an alias for yourself.']);
        }

        ContactAlias::updateOrCreate(
            ['owner_user_id' => $request->user()->id, 'target_user_id' => $user->id],
            ['alias_name' => $validated['alias_name']]
        );

        return back()->with('status', 'alias-updated');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        ContactAlias::where('owner_user_id', $request->user()->id)
            ->where('target_user_id', $user->id)
            ->delete();

        return back()->with('status', 'alias-removed');
    }
}
