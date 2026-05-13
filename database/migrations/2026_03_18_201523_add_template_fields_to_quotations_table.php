<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->string('customer_gstin')->nullable()->after('customer_phone');
            $table->string('customer_state')->nullable()->after('customer_gstin');
            $table->string('customer_pan')->nullable()->after('customer_state');

            $table->string('shipping_name')->nullable()->after('shipping_address');

            $table->decimal('round_off', 15, 2)->default(0)->after('tax_total');
            $table->string('amount_in_words')->nullable()->after('grand_total');

            $table->string('bank_name')->nullable()->after('terms');
            $table->string('bank_account_name')->nullable()->after('bank_name');
            $table->string('bank_account_no')->nullable()->after('bank_account_name');
            $table->string('bank_ifsc')->nullable()->after('bank_account_no');

            $table->string('upi_id')->nullable()->after('bank_ifsc');
            $table->string('qr_code_path')->nullable()->after('upi_id');

            $table->string('authorised_sign_image')->nullable()->after('qr_code_path');
            $table->string('tax_label')->nullable()->after('authorised_sign_image');
            $table->decimal('overall_tax_percent', 8, 2)->default(0)->after('tax_label');
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropColumn([
                'customer_gstin',
                'customer_state',
                'customer_pan',
                'shipping_name',
                'round_off',
                'amount_in_words',
                'bank_name',
                'bank_account_name',
                'bank_account_no',
                'bank_ifsc',
                'upi_id',
                'qr_code_path',
                'authorised_sign_image',
                'tax_label',
                'overall_tax_percent',
            ]);
        });
    }
};
