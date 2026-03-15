<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();

            $table->string('name');
            $table->string('item_code')->nullable();
            $table->string('sku')->nullable();
            $table->string('barcode')->nullable();

            $table->string('hsn_sac_code')->nullable();
            $table->string('model_no')->nullable();
            $table->string('part_no')->nullable();

            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('sales_price', 15, 2)->default(0);
            $table->decimal('mrp', 15, 2)->nullable();

            $table->decimal('tax_percent', 8, 2)->default(0);
            $table->decimal('opening_stock', 15, 3)->default(0);
            $table->decimal('current_stock', 15, 3)->default(0);
            $table->decimal('reorder_level', 15, 3)->default(0);

            $table->decimal('weight', 15, 3)->nullable();
            $table->decimal('length', 15, 3)->nullable();
            $table->decimal('width', 15, 3)->nullable();
            $table->decimal('height', 15, 3)->nullable();

            $table->string('color')->nullable();
            $table->string('size')->nullable();

            $table->string('image')->nullable();
            $table->text('description')->nullable();
            $table->text('notes')->nullable();

            $table->boolean('is_serialized')->default(false);
            $table->boolean('status')->default(true);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['business_id', 'name']);
            $table->index(['business_id', 'item_code']);
            $table->index(['business_id', 'sku']);
            $table->index(['business_id', 'barcode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
