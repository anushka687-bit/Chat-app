<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SRS section 21 distinguishes "Delete For Me" (hide for one user only,
     * message stays intact for everyone else) from "Delete For Everyone"
     * (permanent removal). The spec docs' table list doesn't name a table
     * for the former, so this lightweight pivot fills that gap without
     * touching the messages table itself.
     */
    public function up(): void
    {
        Schema::create('message_hidden_for_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('hidden_at')->useCurrent();

            $table->unique(['message_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_hidden_for_user');
    }
};
