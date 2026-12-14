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
            if (! Schema::hasColumn('shipments', 'project_name')) {
                $table->string('project_name', 150)->nullable()->after('po_number');
            }
            if (! Schema::hasColumn('shipments', 'delivery_address')) {
                $table->text('delivery_address')->nullable()->after('client_address_id');
            }
            if (! Schema::hasColumn('shipments', 'receiver_phone')) {
                $table->string('receiver_phone', 30)->nullable()->after('delivery_address');
            }
        });


        DB::statement('ALTER TABLE `shipments` MODIFY `client_address_id` BIGINT UNSIGNED NULL');

        DB::statement('
            UPDATE `shipments` s
            JOIN `client_addresses` a ON a.id = s.client_address_id
            SET s.delivery_address = a.address
            WHERE s.delivery_address IS NULL
        ');
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['project_name', 'delivery_address', 'receiver_phone']);
        });
    }
};