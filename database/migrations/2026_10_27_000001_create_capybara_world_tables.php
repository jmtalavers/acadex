<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_pets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedInteger('total_xp')->default(0);
            $table->unsignedSmallInteger('level')->default(1);
            $table->boolean('is_visible')->default(true);
            $table->boolean('show_display_name')->default(true);
            $table->timestamps();
            $table->index(['is_visible', 'level']);
        });

        Schema::create('teacher_xp_awards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('faculty_id')->constrained()->restrictOnDelete();
            $table->foreignId('awarded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('course_offering_id')->constrained()->restrictOnDelete();
            $table->uuid('idempotency_key')->unique();
            $table->string('activity', 40);
            $table->text('reason');
            $table->unsignedSmallInteger('xp_per_student');
            $table->unsignedSmallInteger('student_count');
            $table->timestamps();
            $table->index(['awarded_by', 'created_at']);
            $table->index(['course_offering_id', 'created_at']);
        });

        Schema::create('capybara_xp_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_pet_id')->constrained('student_pets')->restrictOnDelete();
            $table->foreignId('teacher_xp_award_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reverses_transaction_id')->nullable()->constrained('capybara_xp_transactions')->restrictOnDelete();
            $table->string('type', 20);
            $table->integer('xp_delta');
            $table->unsignedSmallInteger('level_before');
            $table->unsignedSmallInteger('level_after');
            $table->text('reason');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['teacher_xp_award_id', 'student_pet_id', 'type'], 'capybara_xp_award_pet_type_unique');
            $table->unique('reverses_transaction_id');
            $table->index(['student_pet_id', 'created_at']);
        });

        Schema::create('capybara_appearance_unlocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_pet_id')->constrained('student_pets')->cascadeOnDelete();
            $table->string('unlock_key', 50);
            $table->unsignedSmallInteger('level_required');
            $table->timestamp('unlocked_at')->useCurrent();
            $table->unique(['student_pet_id', 'unlock_key']);
            $table->index(['student_pet_id', 'level_required']);
        });

        DB::table('students')->select('id')->orderBy('id')->chunkById(500, function ($students): void {
            $now = now();
            DB::table('student_pets')->insertOrIgnore($students->map(fn ($student): array => [
                'student_id' => $student->id,
                'total_xp' => 0,
                'level' => 1,
                'is_visible' => true,
                'show_display_name' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capybara_appearance_unlocks');
        Schema::dropIfExists('capybara_xp_transactions');
        Schema::dropIfExists('teacher_xp_awards');
        Schema::dropIfExists('student_pets');
    }
};
