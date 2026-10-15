<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_announcements', function (Blueprint $table): void {
            $table->string('post_type', 20)->default('announcement')->after('faculty_id');
            $table->string('resource_url', 2048)->nullable()->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('course_announcements', function (Blueprint $table): void {
            $table->dropColumn(['post_type', 'resource_url']);
        });
    }
};
