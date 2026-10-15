<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_announcement_comments', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('user_id')->constrained('course_announcement_comments')->cascadeOnDelete();
            $table->index(['parent_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('course_announcement_comments', function (Blueprint $table): void {
            $table->dropIndex(['parent_id', 'created_at']);
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
