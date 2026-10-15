<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_announcement_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_announcement_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt_text', 180)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_announcement_images');
    }
};
