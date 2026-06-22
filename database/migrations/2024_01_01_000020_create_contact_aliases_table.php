<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replaces the earlier (incorrect) design that stored a custom contact
     * name on chat_members. Aliases are owner-specific and must be able to
     * exist independently of any particular chat, so they live in their own
     * table keyed by (owner_user_id, target_user_id).
     */
    public function up(): void
    {
        Schema::create('contact_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('alias_name');
            $table->timestamps();

            // One alias per owner-target pair.
            $table->unique(['owner_user_id', 'target_user_id']);
            $table->index('owner_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_aliases');
    }
};
