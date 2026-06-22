<x-layout :title="$targetUser->profile_name.' — ChitChat'">
    <div class="auth-shell">
        <div class="auth-card" style="max-width: 440px;">
            <a href="{{ url()->previous() }}" class="text-sm text-muted">← Back</a>

            <div style="text-align:center; margin: 18px 0;">
                @if ($canSeeAvatar && $targetUser->profilePictureUrl())
                    <img src="{{ $targetUser->profilePictureUrl() }}" style="width:88px; height:88px; border-radius:50%; object-fit:cover;" alt="">
                @else
                    <div class="avatar-fallback" style="width:88px; height:88px; font-size:26px; margin:0 auto;">{{ strtoupper(mb_substr($targetUser->profile_name,0,1)) }}</div>
                @endif

                <h1 class="mt-12" style="margin-bottom:2px;">{{ $alias ?? $targetUser->profile_name }}</h1>
                <p class="text-faint text-sm">{{ '@'.$targetUser->username }}</p>

                @if ($canSeeOnline)
                    <p class="text-sm" style="color: var(--color-accent);">{{ $targetUser->is_online ? 'Online' : 'Last seen '.$targetUser->last_seen_at?->diffForHumans() }}</p>
                @endif

                @if ($canSeeBio && $targetUser->bio)
                    <p class="text-sm mt-12">{{ $targetUser->bio }}</p>
                @endif
            </div>

            <form method="POST" action="{{ route('chat.start', $targetUser) }}">
                @csrf
                <button type="submit" class="btn btn-primary">Message</button>
            </form>

            <h4 class="text-sm text-muted mt-20" style="text-transform:uppercase; letter-spacing:0.03em;">Custom name</h4>
            <form method="POST" action="{{ route('contacts.alias.store', $targetUser) }}" class="flex gap-8 mt-12">
                @csrf
                <input type="text" name="alias_name" value="{{ $alias }}" placeholder="e.g. Best Friend">
                <button type="submit" class="btn btn-secondary btn-sm">Save</button>
            </form>

            <div class="flex gap-8 mt-20">
                <form method="POST" action="{{ route('users.block', $targetUser) }}" style="flex:1;">
                    @csrf
                    <button type="submit" class="btn btn-secondary" style="width:100%;">Block</button>
                </form>
                <button type="button" class="btn btn-ghost text-danger" id="js-report-user-btn" data-user-id="{{ $targetUser->id }}" style="flex:1;">Report</button>
            </div>
        </div>
    </div>

    <div class="modal-overlay hidden" id="js-report-modal">
        <div class="modal-panel">
            <div class="modal-header"><h2>Report user</h2><button type="button" class="btn-icon btn-ghost js-close-modal">✕</button></div>
            <form method="POST" action="{{ route('report.user', $targetUser) }}">
                @csrf
                <div class="modal-body">
                    <div class="field-group">
                        <label for="reason">Reason</label>
                        <select id="reason" name="reason" required>
                            <option value="spam">Spam</option>
                            <option value="harassment">Harassment</option>
                            <option value="fake_account">Fake account</option>
                            <option value="abuse">Abuse</option>
                            <option value="inappropriate_content">Inappropriate content</option>
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="details">Details (optional)</label>
                        <textarea id="details" name="details" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger">Submit report</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        document.getElementById('js-report-user-btn')?.addEventListener('click', () => {
            document.getElementById('js-report-modal').classList.remove('hidden');
        });
        document.querySelectorAll('.js-close-modal').forEach(btn => {
            btn.addEventListener('click', e => e.target.closest('.modal-overlay').classList.add('hidden'));
        });
    </script>
    @endpush
</x-layout>
