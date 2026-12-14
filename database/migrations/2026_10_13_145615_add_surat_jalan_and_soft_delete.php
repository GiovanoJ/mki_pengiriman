<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `shipment_attachments` MODIFY `type` ENUM(
            'po_document',
            'spp_document',
            'surat_jalan',
            'dispatch_proof'
        ) NOT NULL");

        Schema::table('shipment_attachments', function (Blueprint $table) {
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')
                ->constrained('users')->nullOnDelete();
            $table->string('delete_reason')->nullable()->after('deleted_by');
        });
    }

    public function down(): void
    {
        DB::table('shipment_attachments')->where('type', 'surat_jalan')->delete();

        Schema::table('shipment_attachments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropColumn('delete_reason');
            $table->dropSoftDeletes();
        });

        DB::statement("ALTER TABLE `shipment_attachments` MODIFY `type` ENUM(
            'po_document',
            'spp_document',
            'dispatch_proof'
        ) NOT NULL");
    }
};