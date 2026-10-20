<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_items', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->decimal('amount', 12, 2);
            $table->foreignId('academic_term_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('due_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['is_active', 'academic_term_id']);
        });

        Schema::create('student_charges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('fee_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('academic_term_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->date('due_on')->nullable();
            $table->foreignId('billed_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['student_id', 'due_on']);
            $table->unique(['student_id', 'fee_item_id']);
        });

        Schema::create('student_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_charge_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 30);
            $table->string('reference', 100)->nullable()->unique();
            $table->date('received_on');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['received_on', 'method']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_payments');
        Schema::dropIfExists('student_charges');
        Schema::dropIfExists('fee_items');
    }
};
