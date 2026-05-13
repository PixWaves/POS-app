<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proforma_invoices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();

            $table->string('document_no')->unique();
            $table->date('document_date');
            $table->date('expiry_date')->nullable();

            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_gstin')->nullable();
            $table->string('customer_state')->nullable();
            $table->string('customer_pan')->nullable();

            $table->text('billing_address')->nullable();
            $table->text('shipping_address')->nullable();
            $table->string('shipping_name')->nullable();

            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_total', 15, 2)->default(0);
            $table->decimal('tax_total', 15, 2)->default(0);
            $table->decimal('round_off', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);

            $table->string('amount_in_words')->nullable();

            $table->string('status')->default('draft');
            $table->text('notes')->nullable();
            $table->text('terms')->nullable();

            $table->string('bank_name')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_no')->nullable();
            $table->string('bank_ifsc')->nullable();

            $table->string('upi_id')->nullable();
            $table->string('qr_code_path')->nullable();
            $table->string('authorised_sign_image')->nullable();

            $table->string('tax_label')->nullable();
            $table->decimal('overall_tax_percent', 8, 2)->default(0);

            $table->string('pdf_path')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['business_id', 'document_date']);
            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proforma_invoices');
    }
};
