<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_no')->unique();
            $table->string('po_number');
            $table->foreignId('client_id')->constrained();
            $table->foreignId('client_address_id')->constrained();
            $table->date('delivery_date');
            $table->text('notes')->nullable();

            $table->enum('status', [
                'draft',
                'waiting_admin',
                'rejected',
                'approved',
                'ready_by_warehouse',
                'shipped',
                'completed',
                'cancelled',
            ])->default('draft');

            $table->foreignId('sales_id')->constrained('users');

            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->string('rejection_reason')->nullable();

            $table->foreignId('prepared_by')->nullable()->constrained('users');
            $table->timestamp('prepared_at')->nullable();

            $table->timestamp('shipped_at')->nullable();

            $table->foreignId('completed_by')->nullable()->constrained('users');
            $table->timestamp('completed_at')->nullable();

            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'sales_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
