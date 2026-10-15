<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table): void {
            $table->foreignId('head_user_id')->nullable()->after('college_id')->constrained('users')->nullOnDelete();
        });
        Schema::table('courses', function (Blueprint $table): void {
            $table->foreignId('department_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->index(['department_id', 'status']);
        });
        $courseOwners = DB::table('curriculum_courses')->join('curricula', 'curricula.id', '=', 'curriculum_courses.curriculum_id')
            ->join('programs', 'programs.id', '=', 'curricula.program_id')->whereNotNull('programs.department_id')
            ->orderBy('curriculum_courses.id')->get(['curriculum_courses.course_id', 'programs.department_id']);
        foreach ($courseOwners as $owner) {
            DB::table('courses')->where('id', $owner->course_id)->whereNull('department_id')->update(['department_id' => $owner->department_id]);
        }

        Schema::create('faculty_assignment_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_offering_id')->constrained()->cascadeOnDelete();
            $table->foreignId('faculty_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('request_note')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['course_offering_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faculty_assignment_requests');
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropIndex(['department_id', 'status']);
            $table->dropConstrainedForeignId('department_id');
        });
        Schema::table('departments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('head_user_id');
        });
    }
};
