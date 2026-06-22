<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Chat extends Model
{
    /** @use HasFactory<\Database\Factories\ChatFactory> */
    use HasFactory;

    protected $fillable = [
        'type',
        'name',
        'description',
        'image',
        'created_by',
        'last_message_id',
    ];

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    public function members(): HasMany
    {
        return $this->hasMany(ChatMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'chat_members')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at');
    }

    public function lastMessage(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'last_message_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invites(): HasMany
    {
        return $this->hasMany(GroupInvite::class);
    }

    public function drafts(): HasMany
    {
        return $this->hasMany(Draft::class);
    }

    public function pinnedBy(): HasMany
    {
        return $this->hasMany(PinnedChat::class);
    }

    public function deletions(): HasMany
    {
        return $this->hasMany(ChatDeletion::class);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    public function isPrivate(): bool
    {
        return $this->type === 'private';
    }

    public function isGroup(): bool
    {
        return $this->type === 'group';
    }

    /** For a private chat, returns the "other" participant relative to $user. */
    public function otherParticipant(User $user): ?User
    {
        if (! $this->isPrivate()) {
            return null;
        }

        return $this->users()->where('users.id', '!=', $user->id)->first();
    }

    public function isAdmin(User $user): bool
    {
        return $this->members()->where('user_id', $user->id)->where('role', 'admin')->exists();
    }

    public function isMember(User $user): bool
    {
        return $this->members()->where('user_id', $user->id)->exists();
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::url($this->image) : null;
    }

    /** Display name for the chat from the perspective of $viewer (alias-aware for private chats). */
    public function displayNameFor(User $viewer): string
    {
        if ($this->isGroup()) {
            return $this->name ?? 'Unnamed Group';
        }

        $other = $this->otherParticipant($viewer);

        if (! $other) {
            return 'Unknown';
        }

        return $other->aliasFor($viewer) ?? $other->profile_name;
    }
}
