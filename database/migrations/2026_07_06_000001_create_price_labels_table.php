<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_labels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('model_no');
            $table->decimal('mrp', 15, 2);
            $table->string('offer_type', 20);
            $table->decimal('offer_value', 15, 2);
            $table->decimal('offer_price', 15, 2);
            $table->string('heading');
            $table->string('subheading')->nullable();
            $table->unsignedSmallInteger('width_mm')->default(48);
            $table->unsignedSmallInteger('height_mm')->default(30);
            $table->unsignedInteger('print_count')->default(0);
            $table->timestamp('last_printed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['business_id', 'branch_id', 'created_at']);
            $table->index(['business_id', 'model_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_labels');
    }
};
