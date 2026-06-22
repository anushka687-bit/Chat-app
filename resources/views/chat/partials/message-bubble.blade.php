@php
    $isOut = $message->sender_id === auth()->id();
    $reactionCounts = $message->reactionCounts();
@endphp
<div class="bubble-row {{ $isOut ? 'out' : 'in' }}" data-message-id="{{ $message->id }}">
    <div class="bubble {{ $isOut ? 'out' : 'in' }}">
        <div class="bubble-actions">
            <button type="button" class="js-react-btn" title="React">🙂</button>
            <button type="button" class="js-reply-btn" title="Reply">↩</button>
            <button type="button" class="js-forward-btn" title="Forward">➜</button>
            @if ($message->canBeEditedBy(auth()->user()))
                <button type="button" class="js-edit-btn" title="Edit">✎</button>
            @endif
            @if ($message->canBeDeletedBy(auth()->user()))
                <button type="button" class="js-delete-btn" title="Delete">🗑</button>
            @endif
        </div>

        @if (!$isOut && $activeChat->isGroup())
            <div class="sender-name">{{ $message->senderDisplayName() }}</div>
        @endif

        @if ($message->forwarded_from_message_id)
            <div class="forwarded-tag">➜ Forwarded</div>
        @endif

        @if ($message->replyTo)
            <div class="reply-preview">
                <div class="reply-sender">{{ $message->replyTo->senderDisplayName() }}</div>
                <div class="reply-snippet">{{ \Illuminate\Support\Str::limit($message->replyTo->message_content, 60) }}</div>
            </div>
        @endif

        @if ($message->images->isNotEmpty())
            <div class="images-grid">
                @foreach ($message->images as $img)
                    <img src="{{ $img->url() }}" alt="">
                @endforeach
            </div>
        @endif

        @if ($message->message_content)
            <div class="content">{{ $message->message_content }}</div>
        @endif

        <div class="meta-line">
            @if ($message->edited)
                <span class="edited-tag">(edited)</span>
            @endif
            <span>{{ $message->created_at->format('g:i A') }}</span>
            @if ($isOut)
                @php $status = $message->readStatusFor(auth()->user()); @endphp
                <span class="read-ticks {{ $status === 'seen' ? 'seen' : '' }}">
                    @if ($status === 'sent') ✓
                    @else ✓✓
                    @endif
                </span>
            @endif
        </div>

        @if (!empty($reactionCounts))
            <div class="reactions-row">
                @foreach ($reactionCounts as $type => $count)
                    <span class="reaction-chip">{{ \App\Models\MessageReaction::EMOJI_MAP[$type] ?? '' }} {{ $count }}</span>
                @endforeach
            </div>
        @endif
    </div>
</div>
