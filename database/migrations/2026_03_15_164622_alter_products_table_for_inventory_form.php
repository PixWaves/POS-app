<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'manufacturer_id')) {
                $table->foreignId('manufacturer_id')->nullable()->after('brand_id')->constrained('manufacturers')->nullOnDelete();
            }

            if (!Schema::hasColumn('products', 'type')) {
                $table->string('type')->default('goods')->after('name');
            }

            if (!Schema::hasColumn('products', 'tax_preference')) {
                $table->string('tax_preference')->nullable()->after('hsn_sac_code');
            }

            if (!Schema::hasColumn('products', 'front_image')) {
                $table->string('front_image')->nullable()->after('image');
            }

            if (!Schema::hasColumn('products', 'rear_image')) {
                $table->string('rear_image')->nullable()->after('front_image');
            }

            if (!Schema::hasColumn('products', 'item_type')) {
                $table->string('item_type')->default('single')->after('type');
            }

            if (!Schema::hasColumn('products', 'identifier_type')) {
                $table->string('identifier_type')->nullable()->after('sku');
            }

            if (!Schema::hasColumn('products', 'identifier_value')) {
                $table->string('identifier_value')->nullable()->after('identifier_type');
            }

            if (!Schema::hasColumn('products', 'sales_account_id')) {
                $table->foreignId('sales_account_id')->nullable()->after('sales_price')->constrained('account_ledgers')->nullOnDelete();
            }

            if (!Schema::hasColumn('products', 'sales_description')) {
                $table->text('sales_description')->nullable()->after('sales_account_id');
            }

            if (!Schema::hasColumn('products', 'purchase_account_id')) {
                $table->foreignId('purchase_account_id')->nullable()->after('purchase_price')->constrained('account_ledgers')->nullOnDelete();
            }

            if (!Schema::hasColumn('products', 'purchase_description')) {
                $table->text('purchase_description')->nullable()->after('purchase_account_id');
            }

            if (!Schema::hasColumn('products', 'preferred_vendor')) {
                $table->string('preferred_vendor')->nullable()->after('purchase_description');
            }

            if (!Schema::hasColumn('products', 'intra_tax_rate_id')) {
                $table->foreignId('intra_tax_rate_id')->nullable()->after('tax_percent')->constrained('tax_rates')->nullOnDelete();
            }

            if (!Schema::hasColumn('products', 'inter_tax_rate_id')) {
                $table->foreignId('inter_tax_rate_id')->nullable()->after('intra_tax_rate_id')->constrained('tax_rates')->nullOnDelete();
            }

            if (!Schema::hasColumn('products', 'track_inventory')) {
                $table->boolean('track_inventory')->default(false)->after('current_stock');
            }

            if (!Schema::hasColumn('products', 'inventory_account_id')) {
                $table->foreignId('inventory_account_id')->nullable()->after('track_inventory')->constrained('account_ledgers')->nullOnDelete();
            }

            if (!Schema::hasColumn('products', 'inventory_valuation_method')) {
                $table->string('inventory_valuation_method')->nullable()->after('inventory_account_id');
            }

            if (!Schema::hasColumn('products', 'returnable_item')) {
                $table->boolean('returnable_item')->default(true)->after('reorder_level');
            }

            if (!Schema::hasColumn('products', 'dimension_unit')) {
                $table->string('dimension_unit')->nullable()->after('height');
            }

            if (!Schema::hasColumn('products', 'weight_unit')) {
                $table->string('weight_unit')->nullable()->after('weight');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // keep empty for now to avoid rollback issues on existing dev DB
        });
    }
};
