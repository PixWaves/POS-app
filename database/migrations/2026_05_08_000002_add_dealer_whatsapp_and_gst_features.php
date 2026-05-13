<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dealers')) {
            Schema::create('dealers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('dealer_code', 80);
                $table->string('business_name');
                $table->string('contact_person')->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('alternate_phone', 30)->nullable();
                $table->string('email')->nullable();
                $table->string('gstin', 30)->nullable();
                $table->string('pan_no', 30)->nullable();
                $table->string('city', 120)->nullable();
                $table->string('state', 120)->nullable();
                $table->string('country', 120)->nullable();
                $table->text('billing_address')->nullable();
                $table->text('shipping_address')->nullable();
                $table->decimal('opening_balance', 12, 2)->default(0);
                $table->decimal('credit_limit', 12, 2)->default(0);
                $table->unsignedInteger('payment_terms_days')->default(0);
                $table->string('application_path')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('status')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['business_id', 'dealer_code']);
                $table->index(['business_id', 'branch_id', 'status']);
                $table->index(['business_id', 'state']);
            });
        }

        Schema::table('vouchers', function (Blueprint $table) {
            if (!Schema::hasColumn('vouchers', 'receiver_gstin')) {
                $table->string('receiver_gstin', 30)->nullable()->after('party_name');
            }
        });

        Schema::table('businesses', function (Blueprint $table) {
            if (!Schema::hasColumn('businesses', 'whatsapp_enabled')) {
                $table->boolean('whatsapp_enabled')->default(false)->after('logo');
            }
            if (!Schema::hasColumn('businesses', 'whatsapp_api_key')) {
                $table->text('whatsapp_api_key')->nullable()->after('whatsapp_enabled');
            }
            if (!Schema::hasColumn('businesses', 'whatsapp_phone_number_id')) {
                $table->string('whatsapp_phone_number_id', 80)->nullable()->after('whatsapp_api_key');
            }
            if (!Schema::hasColumn('businesses', 'whatsapp_message_id')) {
                $table->string('whatsapp_message_id', 80)->nullable()->after('whatsapp_phone_number_id');
            }
            if (!Schema::hasColumn('businesses', 'whatsapp_template_name')) {
                $table->string('whatsapp_template_name', 120)->nullable()->after('whatsapp_message_id');
            }
            if (!Schema::hasColumn('businesses', 'whatsapp_template_language')) {
                $table->string('whatsapp_template_language', 20)->nullable()->after('whatsapp_template_name');
            }
            if (!Schema::hasColumn('businesses', 'whatsapp_invoice_template')) {
                $table->text('whatsapp_invoice_template')->nullable()->after('whatsapp_template_language');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'dealer_id')) {
                $table->foreignId('dealer_id')->nullable()->after('customer_id')->constrained('dealers')->nullOnDelete();
            }
            if (!Schema::hasColumn('invoices', 'courier_charge')) {
                $table->decimal('courier_charge', 12, 2)->default(0)->after('tax_total');
            }
        });

        Schema::table('proforma_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('proforma_invoices', 'courier_charge')) {
                $table->decimal('courier_charge', 12, 2)->default(0)->after('tax_total');
            }
        });
    }

    public function down(): void
    {
        Schema::table('proforma_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('proforma_invoices', 'courier_charge')) {
                $table->dropColumn('courier_charge');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'courier_charge')) {
                $table->dropColumn('courier_charge');
            }
            if (Schema::hasColumn('invoices', 'dealer_id')) {
                $table->dropConstrainedForeignId('dealer_id');
            }
        });

        Schema::table('businesses', function (Blueprint $table) {
            foreach ([
                'whatsapp_invoice_template',
                'whatsapp_template_language',
                'whatsapp_template_name',
                'whatsapp_message_id',
                'whatsapp_phone_number_id',
                'whatsapp_api_key',
                'whatsapp_enabled',
            ] as $column) {
                if (Schema::hasColumn('businesses', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('vouchers', function (Blueprint $table) {
            if (Schema::hasColumn('vouchers', 'receiver_gstin')) {
                $table->dropColumn('receiver_gstin');
            }
        });

        if (Schema::hasTable('dealers')) {
            Schema::drop('dealers');
        }
    }
};
