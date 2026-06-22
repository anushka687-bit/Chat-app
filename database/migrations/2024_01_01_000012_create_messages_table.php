<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('message_type', ['text', 'image']);
            $table->text('message_content')->nullable(); // text body, or image caption
            $table->foreignId('reply_to_message_id')->nullable();
            $table->foreignId('forwarded_from_message_id')->nullable();
            $table->boolean('edited')->default(false);
            $table->timestamp('edited_at')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('pinned_at')->nullable();
            $table->timestamps();

            $table->index('chat_id');
            $table->index('sender_id');
            $table->index(['chat_id', 'created_at']);
        });

        // Self-referencing FKs added after table creation to avoid circular dependency issues.
        Schema::table('messages', function (Blueprint $table) {
            $table->foreign('reply_to_message_id')->references('id')->on('messages')->nullOnDelete();
            $table->foreign('forwarded_from_message_id')->references('id')->on('messages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropForeign(['reply_to_message_id']);
            $table->dropForeign(['forwarded_from_message_id']);
        });
        Schema::dropIfExists('messages');
    }
};
