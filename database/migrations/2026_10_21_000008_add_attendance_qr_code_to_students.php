<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->uuid('attendance_qr_code')->nullable()->unique();
        });

        DB::table('students')->whereNull('attendance_qr_code')->orderBy('id')->eachById(function (object $student): void {
            DB::table('students')->where('id', $student->id)->update(['attendance_qr_code' => (string) Str::uuid()]);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropUnique(['attendance_qr_code']);
            $table->dropColumn('attendance_qr_code');
        });
    }
};
