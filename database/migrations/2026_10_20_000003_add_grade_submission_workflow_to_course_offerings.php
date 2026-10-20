<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->string('grade_submission_status', 20)->default('draft')->index();
            $table->timestamp('grade_submitted_at')->nullable();
            $table->foreignId('grade_submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('grade_reviewed_at')->nullable();
            $table->foreignId('grade_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('grade_review_note')->nullable();
        });
        DB::table('course_offerings')->whereExists(function ($query): void {
            $query->selectRaw('1')->from('enrollments')->whereColumn('enrollments.course_offering_id', 'course_offerings.id')->whereNotNull('enrollments.grade_published_at');
        })->update(['grade_submission_status' => 'published']);
    }

    public function down(): void
    {
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->dropForeign(['grade_submitted_by']);
            $table->dropForeign(['grade_reviewed_by']);
            $table->dropIndex(['grade_submission_status']);
            $table->dropColumn(['grade_submission_status', 'grade_submitted_at', 'grade_submitted_by', 'grade_reviewed_at', 'grade_reviewed_by', 'grade_review_note']);
        });
    }
};
