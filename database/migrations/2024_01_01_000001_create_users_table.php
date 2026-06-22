<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('profile_name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->unsignedTinyInteger('age');
            $table->enum('gender', ['male', 'female', 'other', 'prefer_not_to_say']);
            $table->string('phone_number');
            $table->text('bio')->nullable();
            $table->string('profile_picture')->nullable();

            // Privacy settings
            $table->enum('profile_picture_privacy', ['everyone', 'contacts_only', 'nobody'])->default('everyone');
            $table->enum('bio_privacy', ['everyone', 'contacts_only', 'nobody'])->default('everyone');
            $table->enum('online_privacy', ['everyone', 'contacts_only', 'nobody'])->default('everyone');
            $table->boolean('online_status_visible')->default(true);

            // Preferences
            $table->enum('theme_preference', ['light', 'dark'])->default('light');

            // Presence
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_seen_at')->nullable();

            // Admin / moderation
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_suspended')->default(false);
            $table->timestamp('suspended_at')->nullable();

            $table->rememberToken();
            $table->timestamps();

            $table->index('username');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
