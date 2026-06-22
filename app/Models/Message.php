<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    /** @use HasFactory<\Database\Factories\MessageFactory> */
    use HasFactory;

    public const MAX_TEXT_LENGTH = 2000;
    public const EDIT_WINDOW_MINUTES = 15;

    protected $fillable = [
        'chat_id',
        'sender_id',
        'message_type',
        'message_content',
        'reply_to_message_id',
        'forwarded_from_message_id',
        'edited',
        'edited_at',
        'is_pinned',
        'pinned_at',
    ];

    protected function casts(): array
    {
        return [
            'edited' => 'boolean',
            'edited_at' => 'datetime',
            'is_pinned' => 'boolean',
            'pinned_at' => 'datetime',
        ];
    }

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'reply_to_message_id');
    }

    public function forwardedFrom(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'forwarded_from_message_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(MessageImage::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(MessageRead::class);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    public function canBeEditedBy(User $user): bool
    {
        if ($this->sender_id !== $user->id || $this->message_type !== 'text') {
            return false;
        }

        return $this->created_at->diffInMinutes(now()) <= self::EDIT_WINDOW_MINUTES;
    }

    /** Sender can delete their own message; group admins can delete any message in the chat. */
    public function canBeDeletedBy(User $user): bool
    {
        if ($this->sender_id === $user->id) {
            return true;
        }

        return $this->chat->isGroup() && $this->chat->isAdmin($user);
    }

    public function isSenderDeleted(): bool
    {
        return $this->sender_id === null;
    }

    public function senderDisplayName(): string
    {
        return $this->sender?->profile_name ?? 'Deleted User';
    }

    /** Reaction counts grouped by type, e.g. ['love' => 3, 'like' => 1]. */
    public function reactionCounts(): array
    {
        return $this->reactions()
            ->selectRaw('reaction_type, count(*) as count')
            ->groupBy('reaction_type')
            ->pluck('count', 'reaction_type')
            ->toArray();
    }

    public function readStatusFor(User $excludeUser): string
    {
        $otherReads = $this->reads()->where('user_id', '!=', $excludeUser->id);

        if ($otherReads->whereNotNull('seen_at')->exists()) {
            return 'seen';
        }

        if ($otherReads->whereNotNull('delivered_at')->exists()) {
            return 'delivered';
        }

        return 'sent';
    }
}
