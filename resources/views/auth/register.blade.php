<x-layout :title="'Sign up — ChitChat'">
    <div class="auth-shell">
        <div class="auth-card" style="max-width: 560px;">
            <div class="wordmark">ChitChat</div>
            <h1>Create your account</h1>
            <p class="subtitle">Real-time conversations, kept exactly as you left them.</p>

            @if ($errors->any())
                <div class="status-banner" style="background: var(--color-danger-soft); color: var(--color-danger);">
                    Please fix the highlighted fields below.
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
                @csrf

                <div class="field-row">
                    <div class="field-group">
                        <label for="name">Full name</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus>
                        @error('name')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field-group">
                        <label for="profile_name">Display name</label>
                        <input type="text" id="profile_name" name="profile_name" value="{{ old('profile_name') }}" required>
                        @error('profile_name')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="field-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required>
                    <div class="field-hint">Letters, numbers, underscores and periods only.</div>
                    @error('username')<div class="field-error">{{ $message }}</div>@enderror
                </div>

                <div class="field-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required>
                    @error('email')<div class="field-error">{{ $message }}</div>@enderror
                </div>

                <div class="field-row">
                    <div class="field-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                        @error('password')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field-group">
                        <label for="password_confirmation">Confirm password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-group">
                        <label for="age">Age</label>
                        <input type="number" id="age" name="age" min="13" max="120" value="{{ old('age') }}" required>
                        @error('age')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender" required>
                            <option value="">Select…</option>
                            <option value="male" @selected(old('gender')==='male')>Male</option>
                            <option value="female" @selected(old('gender')==='female')>Female</option>
                            <option value="other" @selected(old('gender')==='other')>Other</option>
                            <option value="prefer_not_to_say" @selected(old('gender')==='prefer_not_to_say')>Prefer not to say</option>
                        </select>
                        @error('gender')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="field-group">
                    <label for="phone_number">Phone number</label>
                    <input type="tel" id="phone_number" name="phone_number" value="{{ old('phone_number') }}" required>
                    @error('phone_number')<div class="field-error">{{ $message }}</div>@enderror
                </div>

                <div class="field-group">
                    <label for="bio">Bio <span style="text-transform:none; font-weight:400;">(optional)</span></label>
                    <textarea id="bio" name="bio" rows="2" maxlength="500">{{ old('bio') }}</textarea>
                </div>

                <div class="field-group">
                    <label for="profile_picture">Profile picture <span style="text-transform:none; font-weight:400;">(optional)</span></label>
                    <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/webp">
                </div>

                <button type="submit" class="btn btn-primary mt-12">Create account</button>
            </form>

            <p class="auth-footer">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
        </div>
    </div>
</x-layout>
