<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dealers', function (Blueprint $table) {
            if (!Schema::hasColumn('dealers', 'party_type')) {
                $table->string('party_type', 30)->default('dealer')->after('dealer_code');
            }
            if (!Schema::hasColumn('dealers', 'type_of_business')) {
                $table->string('type_of_business')->nullable()->after('business_name');
            }
            if (!Schema::hasColumn('dealers', 'year_established')) {
                $table->string('year_established', 20)->nullable()->after('type_of_business');
            }
            if (!Schema::hasColumn('dealers', 'designation')) {
                $table->string('designation')->nullable()->after('contact_person');
            }
            if (!Schema::hasColumn('dealers', 'pin_code')) {
                $table->string('pin_code', 20)->nullable()->after('state');
            }
            if (!Schema::hasColumn('dealers', 'current_business_activity')) {
                $table->text('current_business_activity')->nullable()->after('shipping_address');
            }
            if (!Schema::hasColumn('dealers', 'existing_brands')) {
                $table->text('existing_brands')->nullable()->after('current_business_activity');
            }
            if (!Schema::hasColumn('dealers', 'monthly_turnover')) {
                $table->string('monthly_turnover', 50)->nullable()->after('existing_brands');
            }
            if (!Schema::hasColumn('dealers', 'experience_years')) {
                $table->string('experience_years', 50)->nullable()->after('monthly_turnover');
            }
            if (!Schema::hasColumn('dealers', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('payment_terms_days');
            }
            if (!Schema::hasColumn('dealers', 'bank_account_number')) {
                $table->string('bank_account_number', 100)->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('dealers', 'bank_ifsc')) {
                $table->string('bank_ifsc', 30)->nullable()->after('bank_account_number');
            }
            if (!Schema::hasColumn('dealers', 'credit_requirement')) {
                $table->string('credit_requirement')->nullable()->after('bank_ifsc');
            }
            if (!Schema::hasColumn('dealers', 'document_checklist')) {
                $table->json('document_checklist')->nullable()->after('application_path');
            }
            if (!Schema::hasColumn('dealers', 'tds_enabled')) {
                $table->boolean('tds_enabled')->default(false)->after('document_checklist');
            }
            if (!Schema::hasColumn('dealers', 'default_tds_percent')) {
                $table->decimal('default_tds_percent', 5, 2)->default(0)->after('tds_enabled');
            }

            $table->index(['business_id', 'party_type']);
        });
    }

    public function down(): void
    {
        Schema::table('dealers', function (Blueprint $table) {
            foreach ([
                'default_tds_percent',
                'tds_enabled',
                'document_checklist',
                'credit_requirement',
                'bank_ifsc',
                'bank_account_number',
                'bank_name',
                'experience_years',
                'monthly_turnover',
                'existing_brands',
                'current_business_activity',
                'pin_code',
                'designation',
                'year_established',
                'type_of_business',
                'party_type',
            ] as $column) {
                if (Schema::hasColumn('dealers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
