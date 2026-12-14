<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::table('shipment_items', function (Blueprint $table) {
            $table->dropForeign('shipment_items_product_id_foreign'); 
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->dropColumn('product_id');
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->string('product_name', 255)->after('shipment_id');
            $table->string('unit', 50)->after('product_name');
        });

        Schema::dropIfExists('stock_movements');

        Schema::dropIfExists('products');
    }

    public function down(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('name');
            $table->string('unit')->default('pcs');
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(0);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->index('name');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['in', 'out', 'adjustment']);
            $table->integer('quantity');
            $table->integer('stock_after');
            $table->string('note')->nullable();
            $table->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->dropColumn(['product_name', 'unit']);
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->foreignId('product_id')->after('shipment_id')->constrained();
        });
    }
};