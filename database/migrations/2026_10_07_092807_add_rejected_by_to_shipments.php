<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('rejected_by')->nullable()->after('rejection_reason')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable()->after('rejected_by');
        });

        DB::table('shipments')
            ->where('status', 'ditolak')
            ->whereNotNull('approved_by')
            ->update([
                'rejected_by' => DB::raw('approved_by'),
                'rejected_at' => DB::raw('approved_at'),
                'approved_by' => null,
                'approved_at' => null,
            ]);
    }

    public function down(): void
    {
        DB::table('shipments')
            ->where('status', 'ditolak')
            ->whereNotNull('rejected_by')
            ->update([
                'approved_by' => DB::raw('rejected_by'),
                'approved_at' => DB::raw('rejected_at'),
            ]);

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn('rejected_at');
        });
    }
};