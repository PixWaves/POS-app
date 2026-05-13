<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'cgst_percent')) {
                $table->decimal('cgst_percent', 10, 2)->nullable()->after('tax_percent');
            }

            if (!Schema::hasColumn('products', 'sgst_percent')) {
                $table->decimal('sgst_percent', 10, 2)->nullable()->after('cgst_percent');
            }

            if (!Schema::hasColumn('products', 'igst_percent')) {
                $table->decimal('igst_percent', 10, 2)->nullable()->after('sgst_percent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            foreach (['cgst_percent', 'sgst_percent', 'igst_percent'] as $column) {
                if (Schema::hasColumn('products', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
