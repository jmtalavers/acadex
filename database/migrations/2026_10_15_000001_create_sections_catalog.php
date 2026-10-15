<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 40)->unique();
            $table->timestamps();
        });

        DB::table('course_offerings')->select('section')->whereNotNull('section')->distinct()->orderBy('section')->pluck('section')
            ->filter(fn (string $name): bool => trim($name) !== '')
            ->each(fn (string $name) => DB::table('sections')->insertOrIgnore([
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};
