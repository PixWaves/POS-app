<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotation_items', function (Blueprint $table) {
            $table->string('hsn_code')->nullable()->after('description');
            $table->string('model_number')->nullable()->after('hsn_code');
            $table->string('unit_name')->nullable()->after('qty');
            $table->decimal('rate', 15, 2)->default(0)->after('unit_name');
            $table->decimal('amount', 15, 2)->default(0)->after('rate');
            $table->string('tax_type')->nullable()->after('tax_percent');
        });
    }

    public function down(): void
    {
        Schema::table('quotation_items', function (Blueprint $table) {
            $table->dropColumn([
                'hsn_code',
                'model_number',
                'unit_name',
                'rate',
                'amount',
                'tax_type',
            ]);
        });
    }
};
