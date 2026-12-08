<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $categoryPriceColumns = [
            'enable_purchase_price',
            'enable_mrp',
            'enable_listing_price',
            'enable_dealer_price',
            'enable_reseller_price',
        ];

        if (Schema::hasTable('product_categories')) {
            $missingCategoryColumns = array_values(array_filter(
                $categoryPriceColumns,
                fn (string $column): bool => ! Schema::hasColumn('product_categories', $column)
            ));

            if ($missingCategoryColumns !== []) {
                Schema::table('product_categories', function (Blueprint $table) use ($missingCategoryColumns) {
                    foreach ($missingCategoryColumns as $column) {
                        $table->boolean($column)->default(true);
                    }
                });
            }
        }

        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'listing_price')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('listing_price', 15, 2)->nullable()->after('mrp');
            });
        }

        if (Schema::hasColumn('products', 'listing_price') && Schema::hasColumn('products', 'sales_price')) {
            DB::table('products')
                ->whereNull('listing_price')
                ->update(['listing_price' => DB::raw('sales_price')]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'listing_price')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('listing_price');
            });
        }

        if (Schema::hasTable('product_categories')) {
            $existingCategoryColumns = array_values(array_filter([
                'enable_purchase_price',
                'enable_mrp',
                'enable_listing_price',
                'enable_dealer_price',
                'enable_reseller_price',
            ], fn (string $column): bool => Schema::hasColumn('product_categories', $column)));

            if ($existingCategoryColumns !== []) {
                Schema::table('product_categories', function (Blueprint $table) use ($existingCategoryColumns) {
                    $table->dropColumn($existingCategoryColumns);
                });
            }
        }
    }
};
