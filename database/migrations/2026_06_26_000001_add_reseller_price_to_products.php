<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'reseller_price')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('reseller_price', 15, 2)->default(0)->after('dealer_price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'reseller_price')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('reseller_price');
            });
        }
    }
};
