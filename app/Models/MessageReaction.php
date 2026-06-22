<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageReaction extends Model
{
    /** @use HasFactory<\Database\Factories\MessageReactionFactory> */
    use HasFactory;

    protected $fillable = [
        'message_id',
        'user_id',
        'reaction_type',
    ];

    /** Maps internal reaction type to its emoji for display. */
    public const EMOJI_MAP = [
        'love' => '❤️',
        'like' => '👍',
        'laugh' => '😂',
        'wow' => '😮',
        'sad' => '😢',
        'angry' => '😡',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function emoji(): string
    {
        return self::EMOJI_MAP[$this->reaction_type] ?? '';
    }
}
