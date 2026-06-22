<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MessageImage extends Model
{
    /** @use HasFactory<\Database\Factories\MessageImageFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'message_id',
        'image_path',
        'original_filename',
        'file_size',
        'width',
        'height',
        'mime_type',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function url(): string
    {
        return Storage::url($this->image_path);
    }
}
