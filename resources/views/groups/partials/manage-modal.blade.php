<div class="modal-overlay hidden" id="js-group-info-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h2>Manage group</h2>
            <button type="button" class="btn-icon btn-ghost js-close-modal">✕</button>
        </div>
        <div class="modal-body">
            <div style="text-align:center; margin-bottom:18px;">
                @if ($chat->imageUrl())
                    <img src="{{ $chat->imageUrl() }}" style="width:84px; height:84px; border-radius:50%; object-fit:cover;" alt="">
                @else
                    <div class="avatar-fallback" style="width:84px; height:84px; font-size:24px; margin:0 auto;">{{ strtoupper(mb_substr($chat->name, 0, 1)) }}</div>
                @endif

                <form method="POST" action="{{ route('groups.image', $chat) }}" enctype="multipart/form-data" style="margin-top:8px;">
                    @csrf
                    <label class="btn btn-sm btn-secondary" style="cursor:pointer;">
                        Change photo
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="this.form.submit()">
                    </label>
                </form>
            </div>

            <form method="POST" action="{{ route('groups.update', $chat) }}">
                @csrf @method('PUT')
                <div class="field-group">
                    <label for="group_name">Group name</label>
                    <input type="text" id="group_name" name="name" value="{{ $chat->name }}" required>
                </div>
                <div class="field-group">
                    <label for="group_description">Description</label>
                    <textarea id="group_description" name="description" rows="2">{{ $chat->description }}</textarea>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm">Save changes</button>
            </form>

            <hr style="border:none; border-top:1px solid var(--color-border); margin:18px 0;">

            <form method="POST" action="{{ route('groups.invite.create', $chat) }}" class="flex gap-8" style="margin-bottom:18px;">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">Generate invite link</button>
            </form>
            @session('invite_url')
                <div class="status-banner text-sm" style="word-break:break-all;">{{ $value }}</div>
            @endsession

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
                    <div class="user-row-actions flex gap-8 items-center">
                        @if ($member->isAdmin())
                            <span class="role-badge">Admin</span>
                            @if ($member->user_id !== auth()->id())
                                <form method="POST" action="{{ route('groups.admins.demote', [$chat, $member->user]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-ghost btn-sm" title="Demote">Demote</button>
                                </form>
                            @endif
                        @else
                            <form method="POST" action="{{ route('groups.admins.promote', [$chat, $member->user]) }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm">Make admin</button>
                            </form>
                            <form method="POST" action="{{ route('groups.members.remove', [$chat, $member->user]) }}" onsubmit="return confirm('Remove this member?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-sm text-danger">Remove</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="modal-footer">
            @if ($chat->members->count() === 1)
                <form method="POST" action="{{ route('groups.destroy', $chat) }}" onsubmit="return confirm('Permanently delete this group? This cannot be undone.');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete group</button>
                </form>
            @else
                <span class="text-faint text-sm">Remove all other members to delete this group.</span>
            @endif
            <form method="POST" action="{{ route('groups.leave', $chat) }}" onsubmit="return confirm('Leave this group?');">
                @csrf
                <button type="submit" class="btn btn-secondary">Leave group</button>
            </form>
        </div>
    </div>
</div>
