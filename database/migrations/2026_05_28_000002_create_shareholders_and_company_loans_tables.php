<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('shareholders')) {
            Schema::create('shareholders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id');
                $table->string('name');
                $table->string('phone', 30)->nullable();
                $table->string('email')->nullable();
                $table->decimal('share_percent', 5, 2)->default(0);
                $table->decimal('share_amount', 15, 2)->default(0);
                $table->text('notes')->nullable();
                $table->boolean('status')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'status']);
            });
        }

        if (!Schema::hasTable('company_loans')) {
            Schema::create('company_loans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id');
                $table->string('lender_name');
                $table->decimal('loan_amount', 15, 2)->default(0);
                $table->decimal('interest_percent', 5, 2)->default(0);
                $table->decimal('monthly_interest_amount', 15, 2)->default(0);
                $table->decimal('total_interest_paid', 15, 2)->default(0);
                $table->date('start_date')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('status')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_loans');
        Schema::dropIfExists('shareholders');
    }
};
