<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();
        });
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->string('student_number', 40)->unique();
            $table->unsignedSmallInteger('year_level');
            $table->string('status', 30)->default('active');
            $table->timestamps();
        });
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('title');
            $table->decimal('units', 4, 1);
            $table->timestamps();
        });
        Schema::create('course_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_term_id')->constrained()->restrictOnDelete();
            $table->string('section', 40);
            $table->string('instructor')->nullable();
            $table->string('schedule')->nullable();
            $table->string('room', 60)->nullable();
            $table->timestamps();
            $table->unique(['subject_id', 'academic_term_id', 'section']);
        });
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_offering_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('enrolled');
            $table->string('final_grade', 20)->nullable();
            $table->timestamp('grade_published_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'course_offering_id']);
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->string('category', 40)->default('Campus');
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['announcements', 'enrollments', 'course_offerings', 'subjects', 'students', 'academic_terms', 'programs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
