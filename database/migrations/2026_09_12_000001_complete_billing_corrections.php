<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'price_30')) {
                $table->decimal('price_30', 15, 2)->default(0)->after('price_25');
            }
            if (! Schema::hasColumn('products', 'price_40')) {
                $table->decimal('price_40', 15, 2)->default(0)->after('price_30');
            }
        });

        Schema::table('product_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('product_categories', 'enable_price_30')) {
                $table->boolean('enable_price_30')->default(true);
            }
            if (! Schema::hasColumn('product_categories', 'enable_price_40')) {
                $table->boolean('enable_price_40')->default(true);
            }
        });

        Schema::table('businesses', function (Blueprint $table) {
            if (! Schema::hasColumn('businesses', 'warranty_letter_path')) {
                $table->string('warranty_letter_path')->nullable()->after('logo');
            }
        });

        foreach (['invoices', 'proforma_invoices', 'quotations'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'credit_period_days')) {
                    $table->unsignedSmallInteger('credit_period_days')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'attach_warranty_letter')) {
                    $table->boolean('attach_warranty_letter')->default(false)->index();
                }
            });
        }

        if (Schema::hasTable('quotations')) {
            Schema::table('quotations', function (Blueprint $table) {
                if (! Schema::hasColumn('quotations', 'invoice_format')) {
                    $table->string('invoice_format', 20)->default('professional');
                }
                if (! Schema::hasColumn('quotations', 'payment_mode')) {
                    $table->string('payment_mode', 20)->nullable();
                }
                if (! Schema::hasColumn('quotations', 'cash_discount')) {
                    $table->decimal('cash_discount', 15, 2)->default(0);
                }
            });
        }

        foreach (['invoice_items', 'proforma_invoice_items', 'quotation_items'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'product_type')) {
                    $table->string('product_type', 20)->nullable()->index();
                }
                if (! Schema::hasColumn($tableName, 'mrp_snapshot')) {
                    $table->decimal('mrp_snapshot', 15, 2)->default(0);
                }
                if (! Schema::hasColumn($tableName, 'price_type')) {
                    $table->string('price_type', 30)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'taxable_value')) {
                    $table->decimal('taxable_value', 15, 2)->default(0);
                }
            });
        }

        if (! Schema::hasTable('invoice_item_serials')) {
            Schema::create('invoice_item_serials', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
                $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
                $table->foreignId('invoice_item_id')->constrained('invoice_items')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->string('serial_number', 255);
                $table->string('serial_number_normalized', 255);
                $table->timestamps();

                $table->unique(['business_id', 'serial_number_normalized'], 'uniq_active_invoice_serial');
                $table->index(['branch_id', 'product_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_item_serials');

        foreach (['quotation_items', 'proforma_invoice_items', 'invoice_items'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            $columns = array_values(array_filter(
                $tableName === 'quotation_items'
                    ? ['product_type', 'mrp_snapshot', 'price_type', 'taxable_value']
                    : ['product_type', 'mrp_snapshot'],
                fn (string $column): bool => Schema::hasColumn($tableName, $column),
            ));
            if ($columns !== []) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }

        foreach (['quotations', 'proforma_invoices', 'invoices'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            $columns = array_values(array_filter(
                $tableName === 'quotations'
                    ? ['credit_period_days', 'attach_warranty_letter', 'invoice_format', 'payment_mode', 'cash_discount']
                    : ['credit_period_days', 'attach_warranty_letter'],
                fn (string $column): bool => Schema::hasColumn($tableName, $column),
            ));
            if ($columns !== []) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }

        if (Schema::hasTable('businesses') && Schema::hasColumn('businesses', 'warranty_letter_path')) {
            Schema::table('businesses', fn (Blueprint $table) => $table->dropColumn('warranty_letter_path'));
        }

        if (Schema::hasTable('product_categories')) {
            $columns = array_values(array_filter(
                ['enable_price_30', 'enable_price_40'],
                fn (string $column): bool => Schema::hasColumn('product_categories', $column),
            ));
            if ($columns !== []) {
                Schema::table('product_categories', fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }

        if (Schema::hasTable('products')) {
            $columns = array_values(array_filter(
                ['price_30', 'price_40'],
                fn (string $column): bool => Schema::hasColumn('products', $column),
            ));
            if ($columns !== []) {
                Schema::table('products', fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }
    }
};
