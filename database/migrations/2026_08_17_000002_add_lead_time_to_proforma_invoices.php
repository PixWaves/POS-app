<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('proforma_invoices') && ! Schema::hasColumn('proforma_invoices', 'lead_time')) {
            Schema::table('proforma_invoices', function (Blueprint $table) {
                $table->string('lead_time', 150)->nullable()->after('payment_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('proforma_invoices') && Schema::hasColumn('proforma_invoices', 'lead_time')) {
            Schema::table('proforma_invoices', function (Blueprint $table) {
                $table->dropColumn('lead_time');
            });
        }
    }
};
