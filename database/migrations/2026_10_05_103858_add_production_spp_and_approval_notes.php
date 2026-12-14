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
            $table->text('approval_notes')->nullable()->after('rejection_reason');

            $table->enum('production_status', ['ready', 'produksi'])->nullable()->after('delivery_notes');
            $table->date('production_eta')->nullable()->after('production_status');
            $table->string('production_note')->nullable()->after('production_eta');
            $table->foreignId('production_updated_by')->nullable()->after('production_note')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('production_updated_at')->nullable()->after('production_updated_by');
        });

        DB::statement("ALTER TABLE `shipment_attachments` MODIFY `type` ENUM(
            'po_document',
            'spp_document',
            'dispatch_proof'
        ) NOT NULL");
    }

    public function down(): void
    {
        DB::table('shipment_attachments')->where('type', 'spp_document')->delete();

        DB::statement("ALTER TABLE `shipment_attachments` MODIFY `type` ENUM(
            'po_document',
            'dispatch_proof'
        ) NOT NULL");

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('production_updated_by');
            $table->dropColumn([
                'approval_notes',
                'production_status',
                'production_eta',
                'production_note',
                'production_updated_at',
            ]);
        });
    }
};
