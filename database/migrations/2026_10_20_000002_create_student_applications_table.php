<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('requested_program_id')->constrained('programs')->restrictOnDelete();
            $table->string('entry_type', 30);
            $table->unsignedSmallInteger('requested_year_level')->default(1);
            $table->string('contact_number', 40)->nullable();
            $table->text('applicant_note')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('registrar_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_applications');
    }
};
