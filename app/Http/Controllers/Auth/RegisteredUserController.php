<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\ValidUsername;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'unique:users,username', new ValidUsername],
            'profile_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:8'],
            'age' => ['required', 'integer', 'min:13', 'max:120'],
            'gender' => ['required', 'in:male,female,other,prefer_not_to_say'],
            'phone_number' => ['required', 'string', 'max:20'],
            'bio' => ['nullable', 'string', 'max:500'],
            'profile_picture' => ['nullable', 'image', 'max:10240'],
        ]);

        // Username is stored as submitted but treated case-insensitively for
        // uniqueness/search at the query layer; normalize the unique check here too.
        $validated['username'] = strtolower($validated['username']);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'profile_name' => $validated['profile_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'age' => $validated['age'],
            'gender' => $validated['gender'],
            'phone_number' => $validated['phone_number'],
            'bio' => $validated['bio'] ?? null,
        ]);

        if ($request->hasFile('profile_picture')) {
            $service = app(\App\Services\ImageCompressionService::class);
            $path = $service->storeAvatar($request->file('profile_picture'), 'profile_pictures');
            $user->update(['profile_picture' => $path]);
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('chat.index');
    }
}
