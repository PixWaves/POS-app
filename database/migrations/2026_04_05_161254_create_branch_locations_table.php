<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('branch_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('location_type', ['showroom', 'warehouse', 'spares']);
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->index(['business_id', 'branch_id', 'location_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_locations');
    }
};
