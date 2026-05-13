<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'source_proforma_id')) {
                $table->unsignedBigInteger('source_proforma_id')->nullable()->after('dealer_id');
                $table->unique(['business_id', 'source_proforma_id'], 'invoices_business_source_proforma_unique');
            }

            if (!Schema::hasColumn('invoices', 'submission_key')) {
                $table->string('submission_key', 100)->nullable()->after('source_proforma_id');
                $table->unique(['business_id', 'submission_key'], 'invoices_business_submission_key_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'submission_key')) {
                $table->dropUnique('invoices_business_submission_key_unique');
                $table->dropColumn('submission_key');
            }

            if (Schema::hasColumn('invoices', 'source_proforma_id')) {
                $table->dropUnique('invoices_business_source_proforma_unique');
                $table->dropColumn('source_proforma_id');
            }
        });
    }
};
