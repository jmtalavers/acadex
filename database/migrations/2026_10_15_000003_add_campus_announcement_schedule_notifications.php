<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table): void {
            $table->timestamp('notification_sent_at')->nullable()->index();
        });

        DB::table('announcements')->whereNotNull('published_at')->where('published_at', '<=', now())
            ->update(['notification_sent_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table): void {
            $table->dropColumn('notification_sent_at');
        });
    }
};
