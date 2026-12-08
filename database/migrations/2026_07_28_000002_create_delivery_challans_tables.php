<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('delivery_challans')) {
            Schema::create('delivery_challans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();

            $table->string('challan_no');
            $table->date('challan_date');
            $table->string('purpose', 40)->default('other');
            $table->string('status', 30)->default('draft');

            $table->string('recipient_name');
            $table->string('recipient_phone', 30)->nullable();
            $table->string('recipient_gstin', 20)->nullable();
            $table->text('delivery_address')->nullable();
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
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->text('terms')->nullable();

            $table->boolean('eway_bill_required')->default(false);
            $table->string('eway_status', 30)->default('not_requested');
            $table->string('eway_bill_no', 20)->nullable();
            $table->dateTime('eway_generated_at')->nullable();
            $table->dateTime('eway_valid_until')->nullable();
            $table->text('eway_error')->nullable();
            $table->json('eway_response')->nullable();
            $table->uuid('submission_key')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['business_id', 'challan_no']);
            $table->unique(['business_id', 'submission_key']);
            $table->index(['business_id', 'challan_date']);
            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'eway_status']);
            });
        }

        if (! Schema::hasTable('delivery_challan_items')) {
            Schema::create('delivery_challan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_challan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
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
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_challan_items');
        Schema::dropIfExists('delivery_challans');
    }
};
