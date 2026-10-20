<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_booklets', function (Blueprint $table): void {
            $table->id();
            $table->string('booklet_code', 50)->unique();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->string('prefix', 30)->default('');
            $table->unsignedBigInteger('start_number');
            $table->unsignedBigInteger('end_number');
            $table->unsignedBigInteger('next_number');
            $table->unsignedTinyInteger('number_padding')->default(6);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['cashier_id', 'status']);
        });

        Schema::table('student_payments', function (Blueprint $table): void {
            $table->foreignId('receipt_booklet_id')->nullable()->after('official_receipt_no')->constrained('receipt_booklets')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('receipt_booklet_id');
        });
        Schema::dropIfExists('receipt_booklets');
    }
};
