<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('account_ledgers')) {
            Schema::table('account_ledgers', function (Blueprint $table) {
                if (!Schema::hasColumn('account_ledgers', 'opening_balance')) {
                    $table->decimal('opening_balance', 14, 2)->default(0)->after('status');
                }
            });
        }

        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (!Schema::hasColumn('vouchers', 'payment_account_id')) {
                    $table->unsignedBigInteger('payment_account_id')->nullable()->after('ledger_id');
                    $table->index(['business_id', 'payment_account_id'], 'vouchers_business_payment_account_index');
                }

                if (!Schema::hasColumn('vouchers', 'taxable_amount')) {
                    $table->decimal('taxable_amount', 12, 2)->nullable()->after('payment_account_id');
                }

                if (!Schema::hasColumn('vouchers', 'gst_percent')) {
                    $table->decimal('gst_percent', 5, 2)->default(0)->after('taxable_amount');
                }

                if (!Schema::hasColumn('vouchers', 'gst_amount')) {
                    $table->decimal('gst_amount', 12, 2)->default(0)->after('gst_percent');
                }
            });

            Schema::table('vouchers', function (Blueprint $table) {
                if (!Schema::hasColumn('vouchers', 'payment_account_id')) {
                    return;
                }

                $table->foreign('payment_account_id', 'vouchers_payment_account_id_foreign')
                    ->references('id')
                    ->on('account_ledgers')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (Schema::hasColumn('vouchers', 'payment_account_id')) {
                    $table->dropForeign('vouchers_payment_account_id_foreign');
                    $table->dropIndex('vouchers_business_payment_account_index');
                    $table->dropColumn('payment_account_id');
                }

                if (Schema::hasColumn('vouchers', 'taxable_amount')) {
                    $table->dropColumn('taxable_amount');
                }

                if (Schema::hasColumn('vouchers', 'gst_percent')) {
                    $table->dropColumn('gst_percent');
                }

                if (Schema::hasColumn('vouchers', 'gst_amount')) {
                    $table->dropColumn('gst_amount');
                }
            });
        }

        if (Schema::hasTable('account_ledgers') && Schema::hasColumn('account_ledgers', 'opening_balance')) {
            Schema::table('account_ledgers', function (Blueprint $table) {
                $table->dropColumn('opening_balance');
            });
        }
    }
};
