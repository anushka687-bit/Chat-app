<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactAlias extends Model
{
    /** @use HasFactory<\Database\Factories\ContactAliasFactory> */
    use HasFactory;

    protected $fillable = [
        'owner_user_id',
        'target_user_id',
        'alias_name',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
