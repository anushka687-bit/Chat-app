@foreach ($chats as $chat)
    @php
        $isGroup = $chat->isGroup();
        $avatarUrl = $isGroup ? $chat->imageUrl() : $chat->users->first()?->profilePictureUrl();
        $initials = collect(explode(' ', $chat->display_name))->map(fn($w) => mb_substr($w, 0, 1))->take(2)->implode('');
    @endphp
    <a href="{{ route('chat.show', $chat) }}" class="chat-card {{ ($activeChat?->id === $chat->id) ? 'active' : '' }}" data-chat-id="{{ $chat->id }}">
        @if ($avatarUrl)
            <img src="{{ $avatarUrl }}" class="avatar" alt="">
        @else
            <div class="avatar-fallback">{{ strtoupper($initials) ?: '?' }}</div>
        @endif

        <div class="meta">
            <div class="meta-top">
                <span class="name">
                    {{ $chat->display_name }}
                    @if ($chat->is_pinned_for_viewer)
                        <svg class="pin-icon" width="11" height="11" viewBox="0 0 24 24" fill="currentColor" style="display:inline; vertical-align:-1px;"><path d="M16 3l5 5-5.5 5.5L17 18l-1 1-5-5-5 5-1-1 5-5-5-5 1-1 5 5L17 3z"/></svg>
                    @endif
                </span>
                <span class="time">
                    @if ($chat->lastMessage)
                        {{ $chat->lastMessage->created_at->format('g:i A') }}
                    @endif
                </span>
            </div>
            <div class="preview {{ $chat->draft_preview ? 'draft' : '' }}">
                @if ($chat->draft_preview)
                    {{ \Illuminate\Support\Str::limit($chat->draft_preview, 40) }}
                @elseif ($chat->lastMessage)
                    @if ($chat->lastMessage->message_type === 'image')
                        📷 Photo
                    @else
                        {{ \Illuminate\Support\Str::limit($chat->lastMessage->message_content, 40) }}
                    @endif
                @else
                    No messages yet
                @endif
            </div>
        </div>
    </a>
@endforeach

@if ($chats->isEmpty())
    <div class="empty-sidebar">
        <p>No conversations yet.</p>
        <p class="text-sm">Search for someone to start chatting.</p>
    </div>
@endif
