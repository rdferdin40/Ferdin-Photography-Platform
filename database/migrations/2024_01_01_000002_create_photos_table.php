<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('photo_session_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['proof', 'final'])->default('proof');
            $table->string('original_filename');
            $table->string('filename');
            $table->string('full_path');
            $table->string('web_path')->nullable();
            $table->string('watermarked_path')->nullable();
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size');
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->enum('processing_status', [
                'pending',
                'processing',
                'completed',
                'failed'
            ])->default('pending');
            $table->text('processing_error')->nullable();
            $table->boolean('is_selected')->default(false);
            $table->timestamp('selected_at')->nullable();
            $table->integer('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['photo_session_id', 'type', 'processing_status']);
            $table->index(['photo_session_id', 'is_selected']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
