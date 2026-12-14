<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `shipments` MODIFY `status` ENUM(
            'draft',
            'menunggu_konfirmasi_admin',
            'ditolak',
            'disetujui',
            'menunggu_dikirim_pabrik',
            'menunggu_dikirim_gudang',
            'dikirim',
            'selesai',
            'dibatalkan'
        ) NOT NULL DEFAULT 'draft'");

        if (!Schema::hasColumn('shipments', 'factory_ready_by_role')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->enum('factory_ready_by_role', ['pabrik', 'gudang'])
                    ->nullable()
                    ->after('factory_ready_by')
                    ->comment('Role dari user yang siapkan barang');
            });
        }
    }

    public function down(): void
    {
             if (Schema::hasColumn('shipments', 'factory_ready_by_role')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->dropColumn('factory_ready_by_role');
            });
        }

        DB::statement("ALTER TABLE `shipments` MODIFY `status` ENUM(
            'draft',
            'menunggu_konfirmasi_admin',
            'ditolak',
            'disetujui',
            'menunggu_dikirim_pabrik',
            'dikirim',
            'selesai',
            'dibatalkan'
        ) NOT NULL DEFAULT 'draft'");
    }
};