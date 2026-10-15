<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_offering_id')->constrained()->cascadeOnDelete();
            $table->foreignId('faculty_id')->constrained()->restrictOnDelete();
            $table->string('title', 180);
            $table->text('body');
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->index(['course_offering_id', 'published_at']);
        });

        Schema::create('course_announcement_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['course_announcement_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_announcement_comments');
        Schema::dropIfExists('course_announcements');
    }
};
