<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'serial_no')) {
                $table->string('serial_no', 150)->nullable()->after('model_no');
            }

            $table->index(['business_id', 'name'], 'idx_products_business_name');
            $table->index(['business_id', 'model_no'], 'idx_products_business_model');
            $table->index(['business_id', 'hsn_sac_code'], 'idx_products_business_hsn');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'serial_no')) {
                $table->dropColumn('serial_no');
            }

            $table->dropIndex('idx_products_business_name');
            $table->dropIndex('idx_products_business_model');
            $table->dropIndex('idx_products_business_hsn');
        });
    }
};
