<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Legacy data contains duplicated branch-level product rows. This
            // nullable guard preserves those rows while making every new or
            // genuinely renumbered model claim a database-unique key.
            $table->string('model_uniqueness_key', 64)->nullable()->after('model_no');
        });

        $claimedModels = [];
        DB::table('products')
            ->whereNotNull('model_no')
            ->orderBy('id')
            ->chunkById(500, function ($products) use (&$claimedModels) {
                foreach ($products as $product) {
                    $normalized = Str::upper(trim((string) $product->model_no));
                    $claim = $product->business_id.'|'.$normalized;

                    if ($normalized === '' || isset($claimedModels[$claim])) {
                        continue;
                    }

                    DB::table('products')->where('id', $product->id)->update([
                        'model_uniqueness_key' => hash('sha256', $normalized),
                    ]);
                    $claimedModels[$claim] = true;
                }
            });

        Schema::table('products', function (Blueprint $table) {
            $table->unique(
                ['business_id', 'model_uniqueness_key'],
                'products_business_model_guard_unique'
            );
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->string('price_type', 30)->default('listing_price')->after('unit_name');
        });

        Schema::table('proforma_invoice_items', function (Blueprint $table) {
            $table->string('price_type', 30)->default('listing_price')->after('unit_name');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('installation_charge', 15, 2)->default(0)->after('courier_charge');
            $table->decimal('transport_charge', 15, 2)->default(0)->after('installation_charge');
            $table->decimal('additional_charges_tax', 15, 2)->default(0)->after('transport_charge');
            $table->text('payment_details')->nullable()->after('payment_mode');
            $table->foreignId('deleted_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->text('deletion_reason')->nullable()->after('deleted_by');
            $table->timestamp('stock_restored_at')->nullable()->after('deletion_reason');
            $table->softDeletes();
        });

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->decimal('installation_charge', 15, 2)->default(0)->after('courier_charge');
            $table->decimal('transport_charge', 15, 2)->default(0)->after('installation_charge');
            $table->decimal('additional_charges_tax', 15, 2)->default(0)->after('transport_charge');
            $table->string('payment_mode', 30)->nullable()->after('status');
            $table->decimal('paid_amount', 15, 2)->default(0)->after('grand_total');
            $table->text('payment_details')->nullable()->after('payment_mode');
            $table->foreignId('deleted_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->text('deletion_reason')->nullable()->after('deleted_by');
            $table->timestamp('stock_restored_at')->nullable()->after('deletion_reason');
            $table->softDeletes();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('movement_type', 50)->change();
        });

        Schema::create('deleted_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('invoice_type', 30);
            $table->unsignedBigInteger('invoice_id');
            $table->string('invoice_number');
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('deletion_reason');
            $table->json('invoice_snapshot');
            $table->json('product_details');
            $table->json('stock_movement_details')->nullable();
            $table->json('restored_stock_details')->nullable();
            $table->boolean('stock_restored')->default(false);
            $table->timestamp('deleted_on');
            $table->timestamps();

            $table->unique(['invoice_type', 'invoice_id'], 'deleted_invoices_source_unique');
            $table->index(['business_id', 'deleted_on']);
            $table->index(['business_id', 'invoice_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deleted_invoices');

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropColumn([
                'installation_charge',
                'transport_charge',
                'additional_charges_tax',
                'payment_mode',
                'paid_amount',
                'payment_details',
                'deletion_reason',
                'stock_restored_at',
                'deleted_at',
            ]);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropColumn([
                'installation_charge',
                'transport_charge',
                'additional_charges_tax',
                'payment_details',
                'deletion_reason',
                'stock_restored_at',
                'deleted_at',
            ]);
        });

        Schema::table('proforma_invoice_items', function (Blueprint $table) {
            $table->dropColumn('price_type');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn('price_type');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('products_business_model_guard_unique');
            $table->dropColumn('model_uniqueness_key');
        });
    }
};
