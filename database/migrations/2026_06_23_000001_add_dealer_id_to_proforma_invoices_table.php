<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('proforma_invoices') || Schema::hasColumn('proforma_invoices', 'dealer_id')) {
            return;
        }

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->foreignId('dealer_id')
                ->nullable()
                ->after('customer_id')
                ->constrained('dealers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('proforma_invoices') || !Schema::hasColumn('proforma_invoices', 'dealer_id')) {
            return;
        }

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dealer_id');
        });
    }
};
