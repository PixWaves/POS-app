<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('contact_person')->nullable()->after('name');
            $table->string('invoice_prefix')->nullable()->after('gstin');
            $table->string('pincode', 20)->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn([
                'contact_person',
                'invoice_prefix',
                'pincode',
            ]);
        });
    }
};
