<x-layout :title="'Blocked users — ChitChat'">
    <div class="auth-shell">
        <div class="auth-card" style="max-width: 460px;">
            <a href="{{ route('profile.edit') }}" class="text-sm text-muted">← Back to settings</a>
            <h1 class="mt-12">Blocked users</h1>
            <p class="subtitle">Blocked users can't message you, start chats with you, or see your online status.</p>

            @session('status')
                <div class="status-banner">Done.</div>
            @endsession

            @forelse ($blocked as $entry)
                <div class="user-row">
                    @if ($entry->blocked->profilePictureUrl())
                        <img src="{{ $entry->blocked->profilePictureUrl() }}" class="avatar" alt="">
                    @else
                        <div class="avatar-fallback">{{ strtoupper(mb_substr($entry->blocked->profile_name,0,1)) }}</div>
                    @endif
                    <div>
                        <div class="name">{{ $entry->blocked->profile_name }}</div>
                        <div class="username">{{ '@'.$entry->blocked->username }}</div>
                    </div>
                    <form method="POST" action="{{ route('users.unblock', $entry->blocked) }}" class="user-row-actions">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-secondary btn-sm">Unblock</button>
                    </form>
                </div>
            @empty
                <p class="text-faint text-sm">You haven't blocked anyone.</p>
            @endforelse
        </div>
    </div>
</x-layout>
