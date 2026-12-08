<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (!Schema::hasColumn('vouchers', 'tds_percent')) {
                    $table->decimal('tds_percent', 5, 2)->default(0)->after('gst_amount');
                }

                if (!Schema::hasColumn('vouchers', 'tds_amount')) {
                    $table->decimal('tds_amount', 12, 2)->default(0)->after('tds_percent');
                }
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('invoices', 'tds_percent')) {
                    $table->decimal('tds_percent', 5, 2)->default(0)->after('tax_total');
                }

                if (!Schema::hasColumn('invoices', 'tds_amount')) {
                    $table->decimal('tds_amount', 15, 2)->default(0)->after('tds_percent');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                if (Schema::hasColumn('invoices', 'tds_amount')) {
                    $table->dropColumn('tds_amount');
                }

                if (Schema::hasColumn('invoices', 'tds_percent')) {
                    $table->dropColumn('tds_percent');
                }
            });
        }

        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (Schema::hasColumn('vouchers', 'tds_amount')) {
                    $table->dropColumn('tds_amount');
                }

                if (Schema::hasColumn('vouchers', 'tds_percent')) {
                    $table->dropColumn('tds_percent');
                }
            });
        }
    }
};
