<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curricula', function (Blueprint $table): void {
            $table->unique(['program_id', 'academic_year_id', 'version'], 'curricula_program_year_version_unique');
        });
    }

    public function down(): void
    {
        Schema::table('curricula', function (Blueprint $table): void {
            $table->dropUnique('curricula_program_year_version_unique');
        });
    }
};
