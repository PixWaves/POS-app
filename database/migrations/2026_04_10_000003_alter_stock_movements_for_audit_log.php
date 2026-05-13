<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_movements', 'movement_at')) {
                $table->dateTime('movement_at')->nullable()->after('movement_date');
            }

            if (!Schema::hasColumn('stock_movements', 'balance_qty')) {
                $table->decimal('balance_qty', 15, 3)->default(0)->after('qty');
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

            $table->index(['business_id', 'branch_id', 'product_id'], 'idx_sm_business_branch_product');
            $table->index(['business_id', 'movement_type'], 'idx_sm_business_type');
            $table->index(['business_id', 'movement_at'], 'idx_sm_business_movement_at');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            if (Schema::hasColumn('stock_movements', 'from_branch_id')) {
                $table->foreign('from_branch_id')->references('id')->on('branches')->nullOnDelete();
            }

            if (Schema::hasColumn('stock_movements', 'to_branch_id')) {
                $table->foreign('to_branch_id')->references('id')->on('branches')->nullOnDelete();
            }

            if (Schema::hasColumn('stock_movements', 'performed_by')) {
                $table->foreign('performed_by')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            try {
                $table->dropForeign(['from_branch_id']);
            } catch (\Throwable $e) {
            }

            try {
                $table->dropForeign(['to_branch_id']);
            } catch (\Throwable $e) {
            }

            try {
                $table->dropForeign(['performed_by']);
            } catch (\Throwable $e) {
            }

            try {
                $table->dropIndex('idx_sm_business_branch_product');
            } catch (\Throwable $e) {
            }

            try {
                $table->dropIndex('idx_sm_business_type');
            } catch (\Throwable $e) {
            }

            try {
                $table->dropIndex('idx_sm_business_movement_at');
            } catch (\Throwable $e) {
            }

            $dropColumns = [];

            foreach (['movement_at', 'balance_qty', 'from_branch_id', 'to_branch_id', 'performed_by', 'meta'] as $column) {
                if (Schema::hasColumn('stock_movements', $column)) {
                    $dropColumns[] = $column;
                }
            }

            if (!empty($dropColumns)) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
