<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'profile_name',
        'email',
        'password',
        'age',
        'gender',
        'phone_number',
        'bio',
        'profile_picture',
        'profile_picture_privacy',
        'bio_privacy',
        'online_privacy',
        'online_status_visible',
        'theme_preference',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'online_status_visible' => 'boolean',
            'is_online' => 'boolean',
            'is_admin' => 'boolean',
            'is_suspended' => 'boolean',
            'last_seen_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    /** Reserved usernames that may never be registered. */
    public const RESERVED_USERNAMES = [
        'admin', 'system', 'support', 'owner', 'chitchat', 'root', 'moderator',
    ];

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    public function chatMemberships(): HasMany
    {
        return $this->hasMany(ChatMember::class);
    }

    public function chats(): BelongsToMany
    {
        return $this->belongsToMany(Chat::class, 'chat_members')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    /** Aliases this user has created for other people. */
    public function contactAliases(): HasMany
    {
        return $this->hasMany(ContactAlias::class, 'owner_user_id');
    }

    public function drafts(): HasMany
    {
        return $this->hasMany(Draft::class);
    }

    public function pinnedChats(): HasMany
    {
        return $this->hasMany(PinnedChat::class);
    }

    public function chatDeletions(): HasMany
    {
        return $this->hasMany(ChatDeletion::class);
    }

    public function blockedUsers(): HasMany
    {
        return $this->hasMany(BlockedUser::class, 'blocker_id');
    }

    public function blockedByUsers(): HasMany
    {
        return $this->hasMany(BlockedUser::class, 'blocked_user_id');
    }

    public function reportsMade(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function reportsAgainst(): HasMany
    {
        return $this->hasMany(Report::class, 'reported_user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    public function hasBlocked(User $user): bool
    {
        return $this->blockedUsers()->where('blocked_user_id', $user->id)->exists();
    }

    public function isBlockedBy(User $user): bool
    {
        return $this->blockedByUsers()->where('blocker_id', $user->id)->exists();
    }

    /** Alias another user has assigned to THIS user, as seen by $viewer. */
    public function aliasFor(User $viewer): ?string
    {
        return ContactAlias::where('owner_user_id', $viewer->id)
            ->where('target_user_id', $this->id)
            ->value('alias_name');
    }

    public function profilePictureUrl(): ?string
    {
        return $this->profile_picture ? Storage::url($this->profile_picture) : null;
    }

    public function unreadNotificationsCount(): int
    {
        return $this->notifications()->whereNull('read_at')->count();
    }
}
