<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('business_id')->constrained('customers')->nullOnDelete();

            $table->enum('payment_status', ['unpaid', 'partial', 'paid', 'overdue'])->default('unpaid')->after('status');
            $table->decimal('paid_amount', 15, 2)->default(0)->after('grand_total');
            $table->decimal('pending_amount', 15, 2)->default(0)->after('paid_amount');

            $table->index(['business_id', 'customer_id']);
            $table->index(['status']);
            $table->index(['payment_status']);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn(['payment_status', 'paid_amount', 'pending_amount']);
        });
    }
};
