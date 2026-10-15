<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        Schema::create('course_announcement_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reaction', 20);
            $table->timestamps();
            $table->unique(['course_announcement_id', 'user_id']);
            $table->index(['course_announcement_id', 'reaction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_announcement_reactions');
        Schema::dropIfExists('notifications');
    }
};
