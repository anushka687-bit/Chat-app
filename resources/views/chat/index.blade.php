<x-layout :title="$activeChat ? $activeChat->displayNameFor(auth()->user()).' — ChitChat' : 'ChitChat'">
    @php $user = auth()->user(); @endphp

    <div class="app-shell">
        {{-- Icon rail --}}
        <div class="rail">
            <div class="rail-logo">C</div>

            <button type="button" class="rail-btn active" title="Chats">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            </button>

            <button type="button" class="rail-btn js-open-new-group" title="New group">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </button>

            <a href="{{ route('blocked.index') }}" class="rail-btn" title="Blocked users">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.9" y1="4.9" x2="19.1" y2="19.1"/></svg>
            </a>

            @if ($user->is_admin)
                <a href="{{ route('admin.dashboard') }}" class="rail-btn" title="Admin dashboard">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2 3 7v6c0 5 4 9 9 9s9-4 9-9V7l-9-5z"/></svg>
                </a>
            @endif

            <div class="rail-spacer"></div>

            <a href="{{ route('profile.edit') }}" title="{{ $user->profile_name }}">
                @if ($user->profilePictureUrl())
                    <img src="{{ $user->profilePictureUrl() }}" class="rail-avatar" alt="">
                @else
                    <div class="rail-avatar" style="background:var(--color-accent-soft); display:grid; place-items:center; color:var(--color-accent); font-weight:700;">
                        {{ strtoupper(mb_substr($user->profile_name, 0, 1)) }}
                    </div>
                @endif
            </a>
        </div>

        {{-- Sidebar --}}
        <div class="sidebar">
            <div class="sidebar-header">
                <span class="wordmark">ChitChat</span>
                <button type="button" class="composer-icon-btn js-open-new-group" title="New group">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                </button>
            </div>

            <div class="sidebar-search">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                <input type="text" id="js-global-search" placeholder="Search users, chats, messages…" autocomplete="off">
                <div id="js-search-results" class="hidden" style="position:absolute; left:14px; right:14px; top:42px; background:var(--color-surface); border:1px solid var(--color-border); border-radius:var(--radius-md); box-shadow:var(--shadow-md); max-height:340px; overflow-y:auto; z-index:10;"></div>
            </div>

            <div class="sidebar-list" id="js-sidebar-list">
                @include('chat.partials.sidebar-list')
            </div>
        </div>

        {{-- Conversation --}}
        <div class="conversation" id="js-conversation" data-active-chat-id="{{ $activeChat?->id }}">
            @if (!$activeChat)
                <div class="conversation-empty">
                    <div class="wordmark">ChitChat</div>
                    <p>Select a conversation or search for someone to start chatting.</p>
                </div>
            @else
                <div class="conv-header">
                    @php
                        $isGroup = $activeChat->isGroup();
                        $headerAvatar = $isGroup ? $activeChat->imageUrl() : $otherParticipant?->profilePictureUrl();
                        $headerName = $activeChat->displayNameFor($user);
                    @endphp

                    @if ($headerAvatar)
                        <img src="{{ $headerAvatar }}" class="avatar" alt="">
                    @else
                        <div class="avatar-fallback">{{ strtoupper(mb_substr($headerName, 0, 1)) }}</div>
                    @endif

                    <div>
                        <div class="title">
                            {{ $headerName }}
                            @if ($isGroup)<span class="role-badge">{{ $activeChat->members->count() }} members</span>@endif
                        </div>
                        <div class="subtitle" id="js-conv-subtitle">
                            @if (!$isGroup && $otherParticipant?->online_status_visible)
                                <span id="js-online-status" data-user-id="{{ $otherParticipant->id }}">
                                    {{ $otherParticipant->is_online ? 'Online' : 'Offline' }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="conv-header-actions">
                        <button type="button" class="composer-icon-btn js-search-in-chat" title="Search in chat">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        </button>
                        <button type="button" class="composer-icon-btn js-pin-chat" data-pinned="{{ $chats->firstWhere('id', $activeChat->id)?->is_pinned_for_viewer ? '1' : '0' }}" title="Pin chat">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 3l5 5-5.5 5.5L17 18l-1 1-5-5-5 5-1-1 5-5-5-5 1-1 5 5L17 3z"/></svg>
                        </button>
                        @if ($isGroup)
                            <button type="button" class="composer-icon-btn js-group-info" title="Group info">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                            </button>
                        @else
                            <button type="button" class="composer-icon-btn js-user-menu" title="More">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
                            </button>
                        @endif
                        <form method="POST" action="{{ route('chat.destroy', $activeChat) }}" onsubmit="return confirm('Delete this conversation for yourself?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="composer-icon-btn" title="Delete chat">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6"/></svg>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="messages-pane" id="js-messages-pane">
                    @php $lastDate = null; @endphp
                    @foreach ($messages as $message)
                        @php $msgDate = $message->created_at->format('Y-m-d'); @endphp
                        @if ($msgDate !== $lastDate)
                            <div class="day-divider">{{ $message->created_at->isToday() ? 'Today' : $message->created_at->format('F j, Y') }}</div>
                            @php $lastDate = $msgDate; @endphp
                        @endif
                        @include('chat.partials.message-bubble', ['message' => $message])
                    @endforeach
                </div>

                <div class="typing-indicator hidden" id="js-typing-indicator"></div>

                <div class="composer">
                    <div class="reply-context hidden" id="js-reply-context">
                        <div><strong id="js-reply-sender"></strong><div id="js-reply-snippet" class="text-muted"></div></div>
                        <button type="button" id="js-cancel-reply" class="btn-icon btn-ghost">✕</button>
                    </div>

                    <form id="js-composer-form" enctype="multipart/form-data">
                        @csrf
                        <div class="composer-row">
                            <button type="button" class="composer-icon-btn" id="js-attach-btn" title="Attach image">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05 12.25 20.24a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                            </button>
                            <input type="file" id="js-image-input" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="hidden">

                            <textarea id="js-message-input" placeholder="Type a message…" rows="1" maxlength="2000">{{ $draft }}</textarea>

                            <button type="submit" class="composer-icon-btn composer-send" title="Send">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M2 21l21-9L2 3v7l15 2-15 2z"/></svg>
                            </button>
                        </div>
                        <div id="js-image-preview" class="flex gap-8 mt-12"></div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    @if ($activeChat)
        @include('chat.partials.new-chat-modal')
        @if ($isAdmin ?? false)
            @include('groups.partials.manage-modal', ['chat' => $activeChat])
        @elseif ($activeChat->isGroup())
            @include('groups.partials.info-modal', ['chat' => $activeChat])
        @endif
    @else
        @include('chat.partials.new-chat-modal')
    @endif

    @push('scripts')
        <script>window.ChitChat.activeChatId = {{ $activeChat?->id ?? 'null' }};</script>
    @endpush
</x-layout>
