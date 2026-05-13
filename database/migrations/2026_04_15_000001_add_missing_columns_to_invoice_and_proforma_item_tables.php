<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            if (!Schema::hasColumn('invoice_items', 'taxable_value')) {
                $table->decimal('taxable_value', 15, 2)->default(0)->after('discount_amount');
            }

            if (!Schema::hasColumn('invoice_items', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('line_total');
            }

            if (!Schema::hasColumn('invoice_items', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('branch_id');
            }
        });

        Schema::table('proforma_invoice_items', function (Blueprint $table) {
            if (!Schema::hasColumn('proforma_invoice_items', 'lead_time')) {
                $table->string('lead_time')->nullable()->after('product_id');
            }

            if (!Schema::hasColumn('proforma_invoice_items', 'taxable_value')) {
                $table->decimal('taxable_value', 15, 2)->default(0)->after('discount_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $columns = [];

            foreach (['taxable_value', 'branch_id', 'created_by'] as $column) {
                if (Schema::hasColumn('invoice_items', $column)) {
                    $columns[] = $column;
                }
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('proforma_invoice_items', function (Blueprint $table) {
            $columns = [];

            foreach (['lead_time', 'taxable_value'] as $column) {
                if (Schema::hasColumn('proforma_invoice_items', $column)) {
                    $columns[] = $column;
                }
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
