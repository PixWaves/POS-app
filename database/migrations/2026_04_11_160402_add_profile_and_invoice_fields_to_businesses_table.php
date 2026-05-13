<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            if (! Schema::hasColumn('businesses', 'contact_person')) {
                $table->string('contact_person')->nullable()->after('name');
            }

            if (! Schema::hasColumn('businesses', 'business_type')) {
                $table->string('business_type')->nullable()->after('contact_person');
            }

            if (! Schema::hasColumn('businesses', 'country')) {
                $table->string('country')->nullable()->after('business_type');
            }

            if (! Schema::hasColumn('businesses', 'website')) {
                $table->string('website')->nullable()->after('phone');
            }

            if (! Schema::hasColumn('businesses', 'gstin')) {
                $table->string('gstin', 50)->nullable()->after('website');
            }

            if (! Schema::hasColumn('businesses', 'upi_id')) {
                $table->string('upi_id', 100)->nullable()->after('gstin');
            }

            if (! Schema::hasColumn('businesses', 'pan_no')) {
                $table->string('pan_no', 50)->nullable()->after('upi_id');
            }

            if (! Schema::hasColumn('businesses', 'address_line_1')) {
                $table->string('address_line_1')->nullable()->after('pan_no');
            }

            if (! Schema::hasColumn('businesses', 'address_line_2')) {
                $table->string('address_line_2')->nullable()->after('address_line_1');
            }

            if (! Schema::hasColumn('businesses', 'city')) {
                $table->string('city')->nullable()->after('address_line_2');
            }

            if (! Schema::hasColumn('businesses', 'state')) {
                $table->string('state')->nullable()->after('city');
            }

            if (! Schema::hasColumn('businesses', 'postal_code')) {
                $table->string('postal_code', 20)->nullable()->after('state');
            }

            if (! Schema::hasColumn('businesses', 'fiscal_year')) {
                $table->string('fiscal_year', 50)->nullable()->after('postal_code');
            }

            if (! Schema::hasColumn('businesses', 'base_currency')) {
                $table->string('base_currency', 10)->nullable()->after('fiscal_year');
            }

            if (! Schema::hasColumn('businesses', 'currency_symbol')) {
                $table->string('currency_symbol', 10)->nullable()->after('base_currency');
            }

            if (! Schema::hasColumn('businesses', 'timezone')) {
                $table->string('timezone', 100)->nullable()->after('currency_symbol');
            }

            if (! Schema::hasColumn('businesses', 'language')) {
                $table->string('language', 100)->nullable()->after('timezone');
            }

            if (! Schema::hasColumn('businesses', 'date_format')) {
                $table->string('date_format', 50)->nullable()->after('language');
            }

            if (! Schema::hasColumn('businesses', 'date_separator')) {
                $table->string('date_separator', 10)->nullable()->after('date_format');
            }

            if (! Schema::hasColumn('businesses', 'invoice_prefix')) {
                $table->string('invoice_prefix', 30)->nullable()->after('date_separator');
            }

            if (! Schema::hasColumn('businesses', 'invoice_start_number')) {
                $table->unsignedBigInteger('invoice_start_number')->default(1)->after('invoice_prefix');
            }

            if (! Schema::hasColumn('businesses', 'invoice_due_days')) {
                $table->unsignedInteger('invoice_due_days')->default(0)->after('invoice_start_number');
            }

            if (! Schema::hasColumn('businesses', 'invoice_footer')) {
                $table->text('invoice_footer')->nullable()->after('invoice_due_days');
            }

            if (! Schema::hasColumn('businesses', 'invoice_terms')) {
                $table->text('invoice_terms')->nullable()->after('invoice_footer');
            }

            if (! Schema::hasColumn('businesses', 'show_logo_on_invoice')) {
                $table->boolean('show_logo_on_invoice')->default(true)->after('invoice_terms');
            }

            if (! Schema::hasColumn('businesses', 'show_bank_details_on_invoice')) {
                $table->boolean('show_bank_details_on_invoice')->default(true)->after('show_logo_on_invoice');
            }

            if (! Schema::hasColumn('businesses', 'show_upi_on_invoice')) {
                $table->boolean('show_upi_on_invoice')->default(true)->after('show_bank_details_on_invoice');
            }

            if (! Schema::hasColumn('businesses', 'bank_account_name')) {
                $table->string('bank_account_name')->nullable()->after('show_upi_on_invoice');
            }

            if (! Schema::hasColumn('businesses', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('bank_account_name');
            }

            if (! Schema::hasColumn('businesses', 'bank_branch')) {
                $table->string('bank_branch')->nullable()->after('bank_name');
            }

            if (! Schema::hasColumn('businesses', 'bank_account_number')) {
                $table->string('bank_account_number', 100)->nullable()->after('bank_branch');
            }

            if (! Schema::hasColumn('businesses', 'bank_ifsc')) {
                $table->string('bank_ifsc', 50)->nullable()->after('bank_account_number');
            }

            if (! Schema::hasColumn('businesses', 'bank_swift_code')) {
                $table->string('bank_swift_code', 50)->nullable()->after('bank_ifsc');
            }

            if (! Schema::hasColumn('businesses', 'logo')) {
                $table->string('logo')->nullable()->after('bank_swift_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn([
                'contact_person',
                'business_type',
                'country',
                'website',
                'gstin',
                'upi_id',
                'pan_no',
                'address_line_1',
                'address_line_2',
                'city',
                'state',
                'postal_code',
                'fiscal_year',
                'base_currency',
                'currency_symbol',
                'timezone',
                'language',
                'date_format',
                'date_separator',
                'invoice_prefix',
                'invoice_start_number',
                'invoice_due_days',
                'invoice_footer',
                'invoice_terms',
                'show_logo_on_invoice',
                'show_bank_details_on_invoice',
                'show_upi_on_invoice',
                'bank_account_name',
                'bank_name',
                'bank_branch',
                'bank_account_number',
                'bank_ifsc',
                'bank_swift_code',
                'logo',
            ]);
        });
    }
};
