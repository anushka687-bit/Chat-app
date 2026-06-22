<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->string('original_filename')->nullable();
            $table->unsignedInteger('file_size'); // bytes
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('mime_type');
            $table->timestamp('created_at')->useCurrent();

            $table->index('message_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_images');
    }
};
