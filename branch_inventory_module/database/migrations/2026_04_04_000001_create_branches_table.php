<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->string('code', 50);
            $table->string('city', 100)->nullable();
            $table->enum('branch_type', ['showroom', 'warehouse', 'spares'])->default('warehouse');
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'branch_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
