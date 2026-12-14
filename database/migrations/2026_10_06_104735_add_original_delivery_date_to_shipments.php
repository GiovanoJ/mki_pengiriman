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
            $table->date('original_delivery_date')->nullable()->after('delivery_date');
        });

        DB::statement("
            UPDATE `shipments`
            SET `original_delivery_date` = `delivery_date`,
                `delivery_date` = DATE(`shipped_at`)
            WHERE `status` IN ('dikirim', 'selesai')
              AND `shipped_at` IS NOT NULL
              AND `original_delivery_date` IS NULL
        ");
    }

    public function down(): void
    {
        DB::statement("
            UPDATE `shipments`
            SET `delivery_date` = `original_delivery_date`
            WHERE `original_delivery_date` IS NOT NULL
        ");

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn('original_delivery_date');
        });
    }
};