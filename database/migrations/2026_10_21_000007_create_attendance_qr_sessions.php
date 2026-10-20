<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_qr_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_offering_id')->constrained()->cascadeOnDelete();
            $table->date('attendance_date');
            $table->foreignId('started_by')->constrained('users')->restrictOnDelete();
            $table->string('token_hash', 64)->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['course_offering_id', 'attendance_date', 'closed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_qr_sessions');
    }
};
