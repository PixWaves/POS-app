<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {

            $table->string('business_type')->nullable()->after('contact_person');
            $table->string('country')->nullable()->after('business_type');
            $table->string('website')->nullable()->after('phone');
            $table->string('address_line_1')->nullable()->after('address');
            $table->string('address_line_2')->nullable()->after('address_line_1');
            $table->string('city')->nullable()->after('address_line_2');
            $table->string('state')->nullable()->after('city');
            $table->string('postal_code', 20)->nullable()->after('state');
            $table->string('fiscal_year')->nullable()->after('postal_code');
            $table->string('base_currency', 10)->nullable()->after('fiscal_year');
            $table->string('currency_symbol', 10)->nullable()->after('base_currency');
            $table->string('timezone')->nullable()->after('currency_symbol');
            $table->string('language')->nullable()->after('timezone');
            $table->string('date_format')->nullable()->after('language');
            $table->string('date_separator', 10)->nullable()->after('date_format');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn([

                'business_type',
                'country',
                'website',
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
            ]);
        });
    }
};
