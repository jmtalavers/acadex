<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->string('enrollment_status', 20)->default('open');
            $table->string('meeting_days', 20)->nullable();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->index(['academic_term_id', 'enrollment_status']);
        });

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->foreignId('grade_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('grade_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropForeign(['grade_updated_by']);
            $table->dropColumn(['grade_updated_by', 'grade_updated_at']);
        });
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->dropIndex(['academic_term_id', 'enrollment_status']);
            $table->dropColumn(['capacity', 'enrollment_status', 'meeting_days', 'starts_at', 'ends_at']);
        });
    }
};
