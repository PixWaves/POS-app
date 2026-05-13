<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_branch_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('branch_id');
            $table->decimal('opening_qty', 15, 2)->default(0);
            $table->decimal('opening_value', 15, 2)->default(0);
            $table->decimal('inward_qty', 15, 2)->default(0);
            $table->decimal('outward_qty', 15, 2)->default(0);
            $table->decimal('closing_qty', 15, 2)->default(0);
            $table->decimal('closing_value', 15, 2)->default(0);
            $table->decimal('display_qty', 15, 2)->default(0);
            $table->decimal('spares_qty', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'branch_id']);
            $table->index(['business_id', 'branch_id']);
            $table->index(['business_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_branch_stocks');
    }
};
