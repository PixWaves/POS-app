<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('transfer_no', 50)->unique();
            $table->unsignedBigInteger('from_branch_id');
            $table->unsignedBigInteger('to_branch_id');
            $table->dateTime('transfer_at');
            $table->string('status', 30)->default('completed'); // draft, completed, cancelled
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'from_branch_id']);
            $table->index(['business_id', 'to_branch_id']);
            $table->index(['business_id', 'transfer_at']);

            $table->foreign('business_id')->references('id')->on('businesses')->onDelete('cascade');
            $table->foreign('from_branch_id')->references('id')->on('branches')->onDelete('restrict');
            $table->foreign('to_branch_id')->references('id')->on('branches')->onDelete('restrict');
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};
