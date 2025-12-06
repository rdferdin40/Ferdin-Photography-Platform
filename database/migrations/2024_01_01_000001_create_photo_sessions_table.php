<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photo_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('client_name');
            $table->string('client_email');
            $table->date('session_date');
            $table->string('session_location')->nullable();
            $table->string('package_type')->nullable();
            $table->text('notes')->nullable();
            $table->string('access_code', 8)->unique();
            $table->timestamp('access_expires_at');
            $table->enum('status', [
                'draft',
                'active',
                'awaiting_selection',
                'ready_for_finals',
                'completed',
                'archived',
                'expired'
            ])->default('draft');
            $table->integer('proofs_count')->default(0);
            $table->integer('selections_count')->default(0);
            $table->integer('finals_count')->default(0);
            $table->integer('downloads_count')->default(0);
            $table->timestamp('last_client_access_at')->nullable();
            $table->timestamp('selections_submitted_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'access_expires_at']);
            $table->index('client_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photo_sessions');
    }
};
