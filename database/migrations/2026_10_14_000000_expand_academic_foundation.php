<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 20)->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['status', 'starts_on']);
        });

        Schema::create('colleges', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['status', 'name']);
        });

        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('college_id')->constrained()->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['college_id', 'status', 'name']);
        });

        Schema::rename('subjects', 'courses');
        Schema::table('courses', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->decimal('lecture_units', 4, 1)->default(0);
            $table->decimal('laboratory_units', 4, 1)->default(0);
            $table->decimal('total_units', 4, 1)->default(0);
            $table->decimal('lecture_hours', 4, 1)->default(0);
            $table->decimal('laboratory_hours', 4, 1)->default(0);
            $table->string('status', 20)->default('active');
            $table->index(['status', 'code']);
        });
        DB::table('courses')->update([
            'lecture_units' => DB::raw('units'),
            'total_units' => DB::raw('units'),
        ]);

        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->renameColumn('subject_id', 'course_id');
            $table->foreignId('faculty_id')->nullable()->after('academic_term_id');
        });

        Schema::create('course_prerequisites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prerequisite_course_id')->constrained('courses')->restrictOnDelete();
            $table->string('type', 20)->default('prerequisite');
            $table->timestamps();
            $table->unique(['course_id', 'prerequisite_course_id']);
            $table->index(['prerequisite_course_id', 'type']);
        });

        Schema::create('curricula', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->index(['program_id', 'status']);
        });

        Schema::create('curriculum_courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('curriculum_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('recommended_year_level');
            $table->string('recommended_semester', 30);
            $table->string('classification', 20)->default('required');
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->unique(['curriculum_id', 'course_id']);
            $table->index(['curriculum_id', 'recommended_year_level', 'recommended_semester', 'display_order'], 'curriculum_course_order_idx');
        });

        Schema::table('academic_terms', function (Blueprint $table): void {
            $table->foreignId('academic_year_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            $table->date('enrollment_opens_on')->nullable();
            $table->date('enrollment_closes_on')->nullable();
            $table->string('status', 20)->default('active');
            $table->boolean('is_current')->default(false);
            $table->index(['academic_year_id', 'status']);
        });

        $legacyTerms = DB::table('academic_terms')->get(['id', 'starts_on', 'ends_on']);
        foreach ($legacyTerms as $term) {
            $startYear = (int) substr((string) $term->starts_on, 0, 4);
            $endYear = (int) substr((string) $term->ends_on, 0, 4);
            $name = $startYear.'-'.max($startYear + 1, $endYear);
            $yearId = DB::table('academic_years')->where('name', $name)->value('id');
            if ($yearId === null) {
                $yearId = DB::table('academic_years')->insertGetId([
                    'name' => $name,
                    'starts_on' => $startYear.'-06-01',
                    'ends_on' => max($startYear + 1, $endYear).'-05-31',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            DB::table('academic_terms')->where('id', $term->id)->update(['academic_year_id' => $yearId]);
        }

        Schema::table('programs', function (Blueprint $table): void {
            $table->foreignId('department_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            $table->string('degree_type', 40)->default("Bachelor's degree");
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('standard_duration_years')->default(4);
            $table->string('status', 20)->default('active');
            $table->index(['department_id', 'status', 'name']);
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->foreignId('curriculum_id')->nullable()->after('program_id')->constrained()->restrictOnDelete();
            $table->date('admission_date')->nullable();
            $table->index(['program_id', 'status', 'year_level']);
        });

        Schema::create('faculties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('employee_number', 40)->unique();
            $table->string('employment_status', 30)->default('active');
            $table->timestamps();
            $table->index(['department_id', 'employment_status']);
        });

        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->foreign('faculty_id')->references('id')->on('faculties')->restrictOnDelete();
            $table->index(['academic_term_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->dropIndex(['academic_term_id', 'course_id']);
        });
        Schema::dropIfExists('faculties');
        Schema::table('students', function (Blueprint $table): void {
            $table->dropForeign(['curriculum_id']);
            $table->dropIndex(['program_id', 'status', 'year_level']);
            $table->dropColumn(['curriculum_id', 'admission_date']);
        });
        Schema::table('programs', function (Blueprint $table): void {
            $table->dropForeign(['department_id']);
            $table->dropIndex(['department_id', 'status', 'name']);
            $table->dropColumn(['department_id', 'degree_type', 'description', 'standard_duration_years', 'status']);
        });
        Schema::table('academic_terms', function (Blueprint $table): void {
            $table->dropForeign(['academic_year_id']);
            $table->dropIndex(['academic_year_id', 'status']);
            $table->dropColumn(['academic_year_id', 'enrollment_opens_on', 'enrollment_closes_on', 'status', 'is_current']);
        });
        Schema::dropIfExists('curriculum_courses');
        Schema::dropIfExists('curricula');
        Schema::dropIfExists('course_prerequisites');
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->dropForeign(['faculty_id']);
            $table->dropColumn('faculty_id');
            $table->renameColumn('course_id', 'subject_id');
        });
        Schema::rename('courses', 'subjects');
        Schema::table('subjects', function (Blueprint $table): void {
            $table->dropIndex(['status', 'code']);
            $table->dropColumn(['description', 'lecture_units', 'laboratory_units', 'total_units', 'lecture_hours', 'laboratory_hours', 'status']);
        });
        Schema::dropIfExists('departments');
        Schema::dropIfExists('colleges');
        Schema::dropIfExists('academic_years');
    }
};
