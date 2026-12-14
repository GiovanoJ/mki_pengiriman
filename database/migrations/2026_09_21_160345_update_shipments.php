<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // STEP 0: Update ENUM DULU sebelum mengubah data
        // Ini memastikan semua nilai baru sudah diterima oleh kolom
        DB::statement("ALTER TABLE `shipments` MODIFY `status` ENUM(
            'draft',
            'waiting_admin',
            'rejected',
            'approved',
            'ready_by_warehouse',
            'shipped',
            'completed',
            'cancelled',
            'menunggu_konfirmasi_admin',
            'ditolak',
            'disetujui',
            'menunggu_dikirim_pabrik',
            'dikirim',
            'selesai',
            'dibatalkan'
        ) NOT NULL DEFAULT 'draft'");

        // STEP 1: Update data dengan quoted values (setelah ENUM diterima)
        DB::statement("UPDATE `shipments` SET `status` = 'menunggu_konfirmasi_admin' WHERE `status` = 'waiting_admin'");
        DB::statement("UPDATE `shipments` SET `status` = 'ditolak' WHERE `status` = 'rejected'");
        DB::statement("UPDATE `shipments` SET `status` = 'disetujui' WHERE `status` = 'approved'");
        DB::statement("UPDATE `shipments` SET `status` = 'menunggu_dikirim_pabrik' WHERE `status` = 'ready_by_warehouse'");
        DB::statement("UPDATE `shipments` SET `status` = 'dikirim' WHERE `status` = 'shipped'");
        DB::statement("UPDATE `shipments` SET `status` = 'selesai' WHERE `status` = 'completed'");
        DB::statement("UPDATE `shipments` SET `status` = 'dibatalkan' WHERE `status` = 'cancelled'");

        // STEP 2: Rename columns jika belum di-rename
        if (Schema::hasColumn('shipments', 'prepared_by') && !Schema::hasColumn('shipments', 'factory_ready_by')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->renameColumn('prepared_by', 'factory_ready_by');
                $table->renameColumn('prepared_at', 'factory_ready_at');
            });
        }

        // STEP 3: Add shipped_by column jika belum ada
        if (!Schema::hasColumn('shipments', 'shipped_by')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->foreignId('shipped_by')->nullable()->after('shipped_at')->constrained('users')->nullOnDelete();
            });
        }

        // STEP 4: Hapus nilai ENUM lama yang sudah tidak dipakai - HANYA STATUS BARU YANG BENAR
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

    public function down(): void
    {
        // Revert ENUM ke status lama
        DB::statement("ALTER TABLE `shipments` MODIFY `status` ENUM(
            'draft',
            'waiting_admin',
            'rejected',
            'approved',
            'ready_by_warehouse',
            'shipped',
            'completed',
            'cancelled'
        ) NOT NULL DEFAULT 'draft'");

        // Revert data back to old status
        DB::statement("UPDATE `shipments` SET `status` = 'waiting_admin' WHERE `status` = 'menunggu_konfirmasi_admin'");
        DB::statement("UPDATE `shipments` SET `status` = 'rejected' WHERE `status` = 'ditolak'");
        DB::statement("UPDATE `shipments` SET `status` = 'approved' WHERE `status` = 'disetujui'");
        DB::statement("UPDATE `shipments` SET `status` = 'ready_by_warehouse' WHERE `status` = 'menunggu_dikirim_pabrik'");
        DB::statement("UPDATE `shipments` SET `status` = 'shipped' WHERE `status` = 'dikirim'");
        DB::statement("UPDATE `shipments` SET `status` = 'completed' WHERE `status` = 'selesai'");
        DB::statement("UPDATE `shipments` SET `status` = 'cancelled' WHERE `status` = 'dibatalkan'");

        // Revert column names
        if (Schema::hasColumn('shipments', 'factory_ready_by')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->renameColumn('factory_ready_by', 'prepared_by');
                $table->renameColumn('factory_ready_at', 'prepared_at');
            });
        }

        // Drop shipped_by
        if (Schema::hasColumn('shipments', 'shipped_by')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->dropColumn('shipped_by');
            });
        }
    }
};