<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'dealer_price')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('dealer_price', 15, 2)->default(0)->after('purchase_price');
            });
        }

        if (!Schema::hasTable('invoice_payments')) {
            Schema::create('invoice_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->foreignId('dealer_id')->nullable()->constrained('dealers')->nullOnDelete();
                $table->date('payment_date');
                $table->decimal('amount', 15, 2);
                $table->string('payment_mode', 30);
                $table->foreignId('payment_account_id')->nullable()->constrained('account_ledgers')->nullOnDelete();
                $table->string('reference_number')->nullable();
                $table->text('notes')->nullable();
                $table->string('source', 20)->default('manual');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['business_id', 'payment_date']);
                $table->index(['business_id', 'invoice_id']);
                $table->index(['business_id', 'dealer_id']);
                $table->index(['business_id', 'branch_id']);
                $table->index(['business_id', 'source']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoice_payments')) {
            Schema::drop('invoice_payments');
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'dealer_price')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('dealer_price');
            });
        }
    }
};
