<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('accounts')) {
            Schema::create('accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
                $table->string('name');
                $table->string('code');
                $table->string('type', 20);
                $table->foreignId('parent_id')->nullable()->constrained('accounts')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->decimal('opening_balance', 15, 2)->default(0);
                $table->timestamps();

                $table->unique(['business_id', 'code']);
                $table->index(['business_id', 'type']);
                $table->index(['business_id', 'is_active']);
            });
        }

        if (!Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('voucher_no')->nullable();
                $table->date('date');
                $table->text('description')->nullable();
                $table->string('voucher_type', 60);
                $table->string('reference_no')->nullable();
                $table->string('source_type', 60)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->decimal('total_debit', 15, 2)->default(0);
                $table->decimal('total_credit', 15, 2)->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['business_id', 'date']);
                $table->index(['business_id', 'voucher_type']);
                $table->index(['business_id', 'source_type', 'source_id'], 'transactions_business_source_index');
                $table->index(['business_id', 'branch_id']);
            });
        }

        if (!Schema::hasTable('transaction_lines')) {
            Schema::create('transaction_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
                $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
                $table->decimal('debit', 15, 2)->default(0);
                $table->decimal('credit', 15, 2)->default(0);
                $table->text('narration')->nullable();
                $table->timestamps();

                $table->index(['transaction_id', 'account_id']);
                $table->index(['account_id']);
            });
        }

        if (Schema::hasTable('account_ledgers')) {
            Schema::table('account_ledgers', function (Blueprint $table) {
                if (!Schema::hasColumn('account_ledgers', 'code')) {
                    $table->string('code')->nullable()->after('name');
                }

                if (!Schema::hasColumn('account_ledgers', 'account_type')) {
                    $table->string('account_type', 20)->nullable()->after('code');
                }

                if (!Schema::hasColumn('account_ledgers', 'account_id')) {
                    $table->foreignId('account_id')->nullable()->after('opening_balance')->constrained('accounts')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (!Schema::hasColumn('vouchers', 'voucher_category')) {
                    $table->string('voucher_category', 60)->nullable()->after('type');
                }

                if (!Schema::hasColumn('vouchers', 'counterparty_ledger_id')) {
                    $table->foreignId('counterparty_ledger_id')->nullable()->after('payment_account_id')->constrained('account_ledgers')->nullOnDelete();
                }

                if (!Schema::hasColumn('vouchers', 'secondary_ledger_id')) {
                    $table->foreignId('secondary_ledger_id')->nullable()->after('counterparty_ledger_id')->constrained('account_ledgers')->nullOnDelete();
                }

                if (!Schema::hasColumn('vouchers', 'principal_amount')) {
                    $table->decimal('principal_amount', 15, 2)->default(0)->after('secondary_ledger_id');
                }

                if (!Schema::hasColumn('vouchers', 'interest_amount')) {
                    $table->decimal('interest_amount', 15, 2)->default(0)->after('principal_amount');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (Schema::hasColumn('vouchers', 'interest_amount')) {
                    $table->dropColumn('interest_amount');
                }

                if (Schema::hasColumn('vouchers', 'principal_amount')) {
                    $table->dropColumn('principal_amount');
                }

                if (Schema::hasColumn('vouchers', 'secondary_ledger_id')) {
                    $table->dropConstrainedForeignId('secondary_ledger_id');
                }

                if (Schema::hasColumn('vouchers', 'counterparty_ledger_id')) {
                    $table->dropConstrainedForeignId('counterparty_ledger_id');
                }

                if (Schema::hasColumn('vouchers', 'voucher_category')) {
                    $table->dropColumn('voucher_category');
                }
            });
        }

        if (Schema::hasTable('account_ledgers')) {
            Schema::table('account_ledgers', function (Blueprint $table) {
                if (Schema::hasColumn('account_ledgers', 'account_id')) {
                    $table->dropConstrainedForeignId('account_id');
                }

                if (Schema::hasColumn('account_ledgers', 'account_type')) {
                    $table->dropColumn('account_type');
                }

                if (Schema::hasColumn('account_ledgers', 'code')) {
                    $table->dropColumn('code');
                }
            });
        }

        Schema::dropIfExists('transaction_lines');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('accounts');
    }
};
