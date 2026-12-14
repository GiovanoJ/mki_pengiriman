<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_counters', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        $max = [];

        DB::table('shipments')
            ->where('shipment_no', 'like', 'SHP-%')
            ->orderBy('id')
            ->pluck('shipment_no')
            ->each(function ($no) use (&$max) {
                if (preg_match('/^SHP-(\d{4})-(\d+)$/', $no, $m)) {
                    $year = (int) $m[1];
                    $max[$year] = max($max[$year] ?? 0, (int) $m[2]);
                }
            });

        foreach ($max as $year => $last) {
            DB::table('shipment_counters')->insert(['year' => $year, 'last_number' => $last]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_counters');
    }
};