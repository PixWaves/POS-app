<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();

            $table->string('customer_code')->nullable()->unique();
            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('alternate_phone', 30)->nullable();

            $table->string('gstin', 30)->nullable();
            $table->string('pan', 30)->nullable();
            $table->string('state')->nullable();
            $table->string('tax_type')->nullable();

            $table->text('billing_address')->nullable();
            $table->text('shipping_address')->nullable();

            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->enum('opening_balance_type', ['receivable', 'payable'])->default('receivable');

            $table->boolean('status')->default(true);
            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['business_id', 'name']);
            $table->index(['business_id', 'phone']);
            $table->index(['business_id', 'email']);
            $table->index(['business_id', 'gstin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
