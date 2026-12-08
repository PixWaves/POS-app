<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->text('dispatch_address')->nullable()->after('shipping_address');
            $table->decimal('freight_charge', 15, 2)->default(0)->after('transport_charge');
            $table->decimal('packing_charge', 15, 2)->default(0)->after('freight_charge');
        });

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->text('dispatch_address')->nullable()->after('shipping_address');
            $table->decimal('freight_charge', 15, 2)->default(0)->after('transport_charge');
            $table->decimal('packing_charge', 15, 2)->default(0)->after('freight_charge');
        });

        Schema::table('delivery_challans', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('customer_id')->constrained('invoices')->nullOnDelete();
            $table->text('billing_address')->nullable()->after('recipient_gstin');
            $table->text('shipping_address')->nullable()->after('billing_address');
            $table->text('dispatch_address')->nullable()->after('shipping_address');
            $table->index(['business_id', 'invoice_id']);
        });

        Schema::table('delivery_challan_items', function (Blueprint $table) {
            $table->foreignId('invoice_item_id')->nullable()->after('delivery_challan_id')->constrained('invoice_items')->nullOnDelete();
            $table->boolean('is_manual')->default(false)->after('product_id');
            $table->index(['invoice_item_id', 'qty']);
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->boolean('eway_enabled')->default(false)->after('whatsapp_invoice_template');
            $table->string('eway_base_url')->nullable()->after('eway_enabled');
            $table->string('eway_generate_path')->nullable()->after('eway_base_url');
            $table->text('eway_api_key')->nullable()->after('eway_generate_path');
            $table->text('eway_client_id')->nullable()->after('eway_api_key');
            $table->text('eway_client_secret')->nullable()->after('eway_client_id');
            $table->text('eway_auth_token')->nullable()->after('eway_client_secret');
            $table->string('eway_gstin', 15)->nullable()->after('eway_auth_token');
            $table->string('eway_state_code', 2)->nullable()->after('eway_gstin');
            $table->string('eway_pincode', 6)->nullable()->after('eway_state_code');
            $table->unsignedSmallInteger('eway_timeout')->default(30)->after('eway_pincode');
        });

        Schema::create('eway_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('document_no');
            $table->date('document_date');
            $table->string('status', 30)->default('draft');
            $table->string('customer_name');
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_gstin', 20)->nullable();
            $table->text('billing_address')->nullable();
            $table->text('shipping_address')->nullable();
            $table->text('dispatch_address')->nullable();
            $table->string('to_place')->nullable();
            $table->string('to_state')->nullable();
            $table->string('to_state_code', 2)->nullable();
            $table->string('to_pincode', 6)->nullable();
            $table->string('transport_mode', 20)->default('road');
            $table->string('transporter_name')->nullable();
            $table->string('transporter_id', 20)->nullable();
            $table->string('transport_document_no')->nullable();
            $table->date('transport_document_date')->nullable();
            $table->string('vehicle_no', 20)->nullable();
            $table->string('vehicle_type', 10)->default('regular');
            $table->unsignedInteger('distance_km')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_total', 15, 2)->default(0);
            $table->decimal('invoice_value', 15, 2)->default(0);
            $table->string('eway_bill_no', 20)->nullable();
            $table->dateTime('generated_at')->nullable();
            $table->dateTime('valid_until')->nullable();
            $table->text('gateway_error')->nullable();
            $table->json('gateway_response')->nullable();
            $table->uuid('submission_key');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['business_id', 'document_no']);
            $table->unique(['business_id', 'submission_key']);
            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'invoice_id']);
        });

        Schema::create('eway_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eway_bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_item_id')->nullable()->constrained('invoice_items')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_manual')->default(false);
            $table->string('item_name');
            $table->text('description')->nullable();
            $table->string('hsn_code', 20)->nullable();
            $table->decimal('qty', 15, 3)->default(1);
            $table->string('unit_name', 50)->nullable();
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('taxable_value', 15, 2)->default(0);
            $table->decimal('tax_percent', 8, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eway_bill_items');
        Schema::dropIfExists('eway_bills');

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn([
                'eway_enabled', 'eway_base_url', 'eway_generate_path', 'eway_api_key',
                'eway_client_id', 'eway_client_secret', 'eway_auth_token', 'eway_gstin',
                'eway_state_code', 'eway_pincode', 'eway_timeout',
            ]);
        });

        Schema::table('delivery_challan_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_item_id');
            $table->dropColumn('is_manual');
        });

        Schema::table('delivery_challans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropColumn(['billing_address', 'shipping_address', 'dispatch_address']);
        });

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->dropColumn(['dispatch_address', 'freight_charge', 'packing_charge']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['dispatch_address', 'freight_charge', 'packing_charge']);
        });
    }
};
