<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoice_items') && ! Schema::hasColumn('invoice_items', 'purchase_price_snapshot')) {
            Schema::table('invoice_items', function (Blueprint $table) {
                $table->decimal('purchase_price_snapshot', 15, 2)->nullable()->after('mrp_snapshot');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoice_items') && Schema::hasColumn('invoice_items', 'purchase_price_snapshot')) {
            Schema::table('invoice_items', fn (Blueprint $table) => $table->dropColumn('purchase_price_snapshot'));
        }
    }
};
