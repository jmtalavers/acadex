<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_payments', function (Blueprint $table): void {
            $table->string('official_receipt_no', 40)->nullable()->unique()->after('id');
        });
        DB::table('student_payments')->orderBy('id')->chunkById(500, function ($payments): void {
            foreach ($payments as $payment) {
                DB::table('student_payments')->where('id', $payment->id)->update([
                    'official_receipt_no' => 'ACX-'.substr((string) $payment->received_on, 0, 4).'-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_payments', function (Blueprint $table): void {
            $table->dropUnique(['official_receipt_no']);
            $table->dropColumn('official_receipt_no');
        });
    }
};
