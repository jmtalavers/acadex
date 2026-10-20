<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('announcements')->where('category', 'Campus')->update(['category' => 'Acadex']);
    }

    public function down(): void
    {
        // Keep this data normalization one-way so newer Acadex categories are not renamed on rollback.
    }
};
