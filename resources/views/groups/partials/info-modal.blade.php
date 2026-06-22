<div class="modal-overlay hidden" id="js-group-info-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h2>Group info</h2>
            <button type="button" class="btn-icon btn-ghost js-close-modal">✕</button>
        </div>
        <div class="modal-body">
            <div style="text-align:center; margin-bottom:18px;">
                @if ($chat->imageUrl())
                    <img src="{{ $chat->imageUrl() }}" style="width:84px; height:84px; border-radius:50%; object-fit:cover;" alt="">
                @else
                    <div class="avatar-fallback" style="width:84px; height:84px; font-size:24px; margin:0 auto;">{{ strtoupper(mb_substr($chat->name, 0, 1)) }}</div>
                @endif
                <h3 style="margin:12px 0 2px;">{{ $chat->name }}</h3>
                @if ($chat->description)
                    <p class="text-muted text-sm">{{ $chat->description }}</p>
                @endif
            </div>

            <h4 class="text-sm text-muted" style="text-transform:uppercase; letter-spacing:0.03em;">{{ $chat->members->count() }} members</h4>
            @foreach ($chat->members()->with('user')->orderBy('joined_at')->get() as $member)
                <div class="user-row">
                    @if ($member->user->profilePictureUrl())
                        <img src="{{ $member->user->profilePictureUrl() }}" class="avatar" alt="">
                    @else
                        <div class="avatar-fallback">{{ strtoupper(mb_substr($member->user->profile_name, 0, 1)) }}</div>
                    @endif
                    <div>
                        <div class="name">{{ $member->user->aliasFor(auth()->user()) ?? $member->user->profile_name }}</div>
                        <div class="username">{{ '@'.$member->user->username }}</div>
                    </div>
                    @if ($member->isAdmin())
                        <span class="role-badge" style="margin-left:auto;">Admin</span>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="modal-footer">
            <form method="POST" action="{{ route('groups.leave', $chat) }}" onsubmit="return confirm('Leave this group?');">
                @csrf
                <button type="submit" class="btn btn-danger">Leave group</button>
            </form>
        </div>
    </div>
</div>
