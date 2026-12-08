<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (! Schema::hasColumn('products', 'price_50')) {
                    $after = Schema::hasColumn('products', 'price_25') ? 'price_25' : 'reseller_price';
                    $table->decimal('price_50', 15, 2)->default(0)->after($after);
                }
                if (! Schema::hasColumn('products', 'price_55')) {
                    $after = Schema::hasColumn('products', 'price_50') ? 'price_50' : (
                        Schema::hasColumn('products', 'price_25') ? 'price_25' : 'reseller_price'
                    );
                    $table->decimal('price_55', 15, 2)->default(0)->after($after);
                }
            });
        }

        if (Schema::hasTable('product_categories')) {
            Schema::table('product_categories', function (Blueprint $table) {
                if (! Schema::hasColumn('product_categories', 'enable_price_50')) {
                    $table->boolean('enable_price_50')->default(true);
                }
                if (! Schema::hasColumn('product_categories', 'enable_price_55')) {
                    $table->boolean('enable_price_55')->default(true);
                }
            });
        }

        if (Schema::hasTable('invoices') && ! Schema::hasColumn('invoices', 'dispatch_from_address')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->text('dispatch_from_address')->nullable()->after('dispatch_address');
            });
        }

        if (Schema::hasTable('proforma_invoices') && ! Schema::hasColumn('proforma_invoices', 'dispatch_from_address')) {
            Schema::table('proforma_invoices', function (Blueprint $table) {
                $table->text('dispatch_from_address')->nullable()->after('dispatch_address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'dispatch_from_address')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('dispatch_from_address');
            });
        }

        if (Schema::hasTable('proforma_invoices') && Schema::hasColumn('proforma_invoices', 'dispatch_from_address')) {
            Schema::table('proforma_invoices', function (Blueprint $table) {
                $table->dropColumn('dispatch_from_address');
            });
        }

        if (Schema::hasTable('product_categories')) {
            $columns = array_values(array_filter(
                ['enable_price_50', 'enable_price_55'],
                fn (string $column): bool => Schema::hasColumn('product_categories', $column)
            ));
            if ($columns !== []) {
                Schema::table('product_categories', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('products')) {
            $columns = array_values(array_filter(
                ['price_50', 'price_55'],
                fn (string $column): bool => Schema::hasColumn('products', $column)
            ));
            if ($columns !== []) {
                Schema::table('products', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
