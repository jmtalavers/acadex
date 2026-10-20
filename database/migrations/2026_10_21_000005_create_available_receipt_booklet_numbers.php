<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('available_receipt_booklet_numbers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('receipt_booklet_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('serial_number');
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->unique(['receipt_booklet_id', 'serial_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('available_receipt_booklet_numbers');
    }
};
