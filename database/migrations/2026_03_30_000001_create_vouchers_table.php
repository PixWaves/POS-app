<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->date('voucher_date');
            $table->string('voucher_no', 30)->unique();
            $table->enum('type', ['income', 'expense']);
            $table->unsignedBigInteger('ledger_id');
            $table->decimal('amount', 10, 2);
            $table->string('party_name')->nullable();
            $table->text('narration')->nullable();
            $table->string('attachment_path')->nullable();
            $table->enum('payment_mode', ['cash', 'bank', 'upi']);
            $table->string('reference_number')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'type']);
            $table->index(['business_id', 'voucher_date']);
            $table->index(['business_id', 'ledger_id']);
            $table->index(['business_id', 'payment_mode']);
            $table->index(['business_id', 'branch_id']);

            $table->foreign('business_id')->references('id')->on('businesses')->cascadeOnDelete();
            $table->foreign('ledger_id')->references('id')->on('account_ledgers')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
