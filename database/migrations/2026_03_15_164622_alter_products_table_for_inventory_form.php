<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('manufacturer_id')->nullable()->after('brand_id')->constrained('manufacturers')->nullOnDelete();

            $table->string('type')->default('goods')->after('name'); // goods / service
            $table->string('tax_preference')->nullable()->after('hsn_sac_code');

            $table->string('front_image')->nullable()->after('image');
            $table->string('rear_image')->nullable()->after('front_image');

            $table->string('item_type')->default('single')->after('type'); // single / variants
            $table->string('identifier_type')->nullable()->after('sku');
            $table->string('identifier_value')->nullable()->after('identifier_type');

            $table->foreignId('sales_account_id')->nullable()->after('sales_price')->constrained('account_ledgers')->nullOnDelete();
            $table->text('sales_description')->nullable()->after('sales_account_id');

            $table->foreignId('purchase_account_id')->nullable()->after('purchase_price')->constrained('account_ledgers')->nullOnDelete();
            $table->text('purchase_description')->nullable()->after('purchase_account_id');
            $table->string('preferred_vendor')->nullable()->after('purchase_description');

            $table->foreignId('intra_tax_rate_id')->nullable()->after('tax_percent')->constrained('tax_rates')->nullOnDelete();
            $table->foreignId('inter_tax_rate_id')->nullable()->after('intra_tax_rate_id')->constrained('tax_rates')->nullOnDelete();

            $table->boolean('track_inventory')->default(false)->after('current_stock');
            $table->foreignId('inventory_account_id')->nullable()->after('track_inventory')->constrained('account_ledgers')->nullOnDelete();
            $table->string('inventory_valuation_method')->nullable()->after('inventory_account_id');

            $table->boolean('returnable_item')->default(true)->after('reorder_level');

            $table->string('dimension_unit')->nullable()->after('height');
            $table->string('weight_unit')->nullable()->after('weight');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manufacturer_id');
            $table->dropColumn('type');
            $table->dropColumn('tax_preference');
            $table->dropColumn('front_image');
            $table->dropColumn('rear_image');
            $table->dropColumn('item_type');
            $table->dropColumn('identifier_type');
            $table->dropColumn('identifier_value');
            $table->dropConstrainedForeignId('sales_account_id');
            $table->dropColumn('sales_description');
            $table->dropConstrainedForeignId('purchase_account_id');
            $table->dropColumn('purchase_description');
            $table->dropColumn('preferred_vendor');
            $table->dropConstrainedForeignId('intra_tax_rate_id');
            $table->dropConstrainedForeignId('inter_tax_rate_id');
            $table->dropColumn('track_inventory');
            $table->dropConstrainedForeignId('inventory_account_id');
            $table->dropColumn('inventory_valuation_method');
            $table->dropColumn('returnable_item');
            $table->dropColumn('dimension_unit');
            $table->dropColumn('weight_unit');
        });
    }
};
