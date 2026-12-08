<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'marketer_id')) {
                $table->string('marketer_id', 100)->nullable()->after('dealer_id');
            }
            if (!Schema::hasColumn('invoices', 'lead_source')) {
                $table->string('lead_source', 100)->nullable()->after('marketer_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            foreach (['lead_source', 'marketer_id'] as $column) {
                if (Schema::hasColumn('invoices', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
