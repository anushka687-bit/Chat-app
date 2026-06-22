<x-layout :title="'Settings — ChitChat'">
    <div class="auth-shell">
        <div class="auth-card" style="max-width: 520px;">
            <a href="{{ route('chat.index') }}" class="text-sm text-muted">← Back to chats</a>
            <h1 class="mt-12">Profile & settings</h1>

            @session('status')
                <div class="status-banner">Saved.</div>
            @endsession

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf @method('PUT')

                <div style="text-align:center; margin-bottom:20px;">
                    @if ($user->profilePictureUrl())
                        <img src="{{ $user->profilePictureUrl() }}" style="width:88px; height:88px; border-radius:50%; object-fit:cover;" alt="">
                    @else
                        <div class="avatar-fallback" style="width:88px; height:88px; font-size:26px; margin:0 auto;">{{ strtoupper(mb_substr($user->profile_name,0,1)) }}</div>
                    @endif
                    <div class="field-group mt-12">
                        <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>

                <div class="field-group">
                    <label for="profile_name">Display name</label>
                    <input type="text" id="profile_name" name="profile_name" value="{{ old('profile_name', $user->profile_name) }}" required>
                </div>

                <div class="field-group">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" rows="2" maxlength="500">{{ old('bio', $user->bio) }}</textarea>
                </div>

                <h4 class="text-sm text-muted mt-20" style="text-transform:uppercase; letter-spacing:0.03em;">Privacy</h4>

                <div class="field-group mt-12">
                    <label for="profile_picture_privacy">Who can see my profile picture</label>
                    <select id="profile_picture_privacy" name="profile_picture_privacy">
                        <option value="everyone" @selected($user->profile_picture_privacy==='everyone')>Everyone</option>
                        <option value="contacts_only" @selected($user->profile_picture_privacy==='contacts_only')>Contacts only</option>
                        <option value="nobody" @selected($user->profile_picture_privacy==='nobody')>Nobody</option>
                    </select>
                </div>

                <div class="field-group">
                    <label for="bio_privacy">Who can see my bio</label>
                    <select id="bio_privacy" name="bio_privacy">
                        <option value="everyone" @selected($user->bio_privacy==='everyone')>Everyone</option>
                        <option value="contacts_only" @selected($user->bio_privacy==='contacts_only')>Contacts only</option>
                        <option value="nobody" @selected($user->bio_privacy==='nobody')>Nobody</option>
                    </select>
                </div>

                <div class="field-group">
                    <label for="online_privacy">Who can see my online status</label>
                    <select id="online_privacy" name="online_privacy">
                        <option value="everyone" @selected($user->online_privacy==='everyone')>Everyone</option>
                        <option value="contacts_only" @selected($user->online_privacy==='contacts_only')>Contacts only</option>
                        <option value="nobody" @selected($user->online_privacy==='nobody')>Nobody</option>
                    </select>
                </div>

                <div class="field-group flex items-center gap-8">
                    <input type="hidden" name="online_status_visible" value="0">
                    <input type="checkbox" name="online_status_visible" value="1" id="online_status_visible" style="width:auto;" @checked($user->online_status_visible)>
                    <label for="online_status_visible" style="text-transform:none; font-weight:500; margin:0;">Show my online status at all</label>
                </div>

                <button type="submit" class="btn btn-primary mt-12">Save changes</button>
            </form>

            <form method="POST" action="{{ route('profile.theme') }}" class="mt-20">
                @csrf @method('PUT')
                <label for="theme_preference">Theme</label>
                <select id="theme_preference" name="theme_preference" onchange="this.form.submit()">
                    <option value="light" @selected($user->theme_preference==='light')>Light</option>
                    <option value="dark" @selected($user->theme_preference==='dark')>Dark</option>
                </select>
            </form>

            <div class="mt-20">
                <a href="{{ route('blocked.index') }}" class="text-sm" style="color:var(--color-accent); font-weight:600;">Manage blocked users →</a>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="mt-20">
                @csrf
                <button type="submit" class="btn btn-secondary" style="width:100%;">Log out</button>
            </form>
        </div>
    </div>
</x-layout>
