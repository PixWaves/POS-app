<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_branch_stocks', function (Blueprint $table) {
            if (!Schema::hasColumn('product_branch_stocks', 'updated_by')) {
                $table->unsignedBigInteger('updated_by')->nullable()->after('spares_qty');
            }

            if (!Schema::hasColumn('product_branch_stocks', 'last_movement_at')) {
                $table->dateTime('last_movement_at')->nullable()->after('updated_by');
            }

            if (!Schema::hasColumn('product_branch_stocks', 'branch_code_snapshot')) {
                $table->string('branch_code_snapshot', 50)->nullable()->after('branch_id');
            }
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_movements', 'movement_at')) {
                $table->dateTime('movement_at')->nullable()->after('movement_date');
            }

            if (!Schema::hasColumn('stock_movements', 'balance_qty')) {
                $table->decimal('balance_qty', 15, 2)->default(0)->after('qty');
            }

            if (!Schema::hasColumn('stock_movements', 'from_branch_id')) {
                $table->unsignedBigInteger('from_branch_id')->nullable()->after('branch_id');
            }

            if (!Schema::hasColumn('stock_movements', 'to_branch_id')) {
                $table->unsignedBigInteger('to_branch_id')->nullable()->after('from_branch_id');
            }

            if (!Schema::hasColumn('stock_movements', 'performed_by')) {
                $table->unsignedBigInteger('performed_by')->nullable()->after('created_by');
            }

            if (!Schema::hasColumn('stock_movements', 'meta')) {
                $table->json('meta')->nullable()->after('notes');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'markup_percent')) {
                $table->decimal('markup_percent', 8, 2)->default(0)->after('purchase_price');
            }
        });

        DB::statement("
            UPDATE stock_movements
            SET movement_at = CONCAT(movement_date, ' 00:00:00')
            WHERE movement_at IS NULL AND movement_date IS NOT NULL
        ");
    }

    public function down(): void
    {
        Schema::table('product_branch_stocks', function (Blueprint $table) {
            foreach (['updated_by', 'last_movement_at', 'branch_code_snapshot'] as $column) {
                if (Schema::hasColumn('product_branch_stocks', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            foreach (['movement_at', 'balance_qty', 'from_branch_id', 'to_branch_id', 'performed_by', 'meta'] as $column) {
                if (Schema::hasColumn('stock_movements', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'markup_percent')) {
                $table->dropColumn('markup_percent');
            }
        });
    }
};
