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
                if (!Schema::hasColumn('vouchers', 'source_type')) {
                    $table->string('source_type', 60)->nullable()->after('branch_id');
                }

                if (!Schema::hasColumn('vouchers', 'source_id')) {
                    $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
                }

                if (!Schema::hasColumn('vouchers', 'is_system_generated')) {
                    $table->boolean('is_system_generated')->default(false)->after('source_id');
                }
            });
        }

        if (Schema::hasTable('invoices') && !Schema::hasColumn('invoices', 'advance_applied_amount')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->decimal('advance_applied_amount', 12, 2)->default(0)->after('paid_amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (Schema::hasColumn('vouchers', 'is_system_generated')) {
                    $table->dropColumn('is_system_generated');
                }

                if (Schema::hasColumn('vouchers', 'source_id')) {
                    $table->dropColumn('source_id');
                }

                if (Schema::hasColumn('vouchers', 'source_type')) {
                    $table->dropColumn('source_type');
                }
            });
        }

        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'advance_applied_amount')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('advance_applied_amount');
            });
        }
    }
};
