<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('private_conversations', function (Blueprint $table): void {
            $table->foreignId('course_offering_id')->nullable()->change();
            $table->foreignId('faculty_id')->nullable()->change();
            $table->foreignId('other_student_id')->nullable()->after('student_id')->constrained('students')->cascadeOnDelete();
            $table->unique(['student_id', 'other_student_id'], 'private_student_conversation_participants_unique');
        });
    }

    public function down(): void
    {
        if (DB::table('private_conversations')->whereNotNull('other_student_id')->exists()) {
            throw new RuntimeException('Student-to-student conversations exist. Preserve their data before rolling back this migration.');
        }

        Schema::table('private_conversations', function (Blueprint $table): void {
            $table->dropUnique('private_student_conversation_participants_unique');
            $table->dropConstrainedForeignId('other_student_id');
            $table->foreignId('course_offering_id')->nullable(false)->change();
            $table->foreignId('faculty_id')->nullable(false)->change();
        });
    }
};
