<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_terms', function (Blueprint $table): void {
            $table->dropUnique('academic_terms_name_unique');
            $table->unique(['academic_year_id', 'name'], 'academic_terms_year_name_unique');
        });
        DB::statement('CREATE UNIQUE INDEX academic_terms_one_current_idx ON academic_terms (is_current) WHERE is_current = true');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS academic_terms_one_current_idx');
        Schema::table('academic_terms', function (Blueprint $table): void {
            $table->dropUnique('academic_terms_year_name_unique');
            $table->unique('name');
        });
    }
};
