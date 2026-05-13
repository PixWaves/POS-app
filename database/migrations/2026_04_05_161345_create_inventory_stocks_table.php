<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_location_id')->constrained('branch_locations')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();

            $table->decimal('opening_qty', 15, 3)->default(0);
            $table->decimal('opening_value', 15, 2)->default(0);
            $table->decimal('inward_qty', 15, 3)->default(0);
            $table->decimal('outward_qty', 15, 3)->default(0);
            $table->decimal('closing_qty', 15, 3)->default(0);
            $table->decimal('closing_value', 15, 2)->default(0);
            $table->decimal('reorder_level', 15, 3)->default(0);
            $table->timestamps();

            $table->unique(['branch_location_id', 'product_id'], 'uniq_location_product_stock');
            $table->index(['business_id', 'branch_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_stocks');
    }
};
