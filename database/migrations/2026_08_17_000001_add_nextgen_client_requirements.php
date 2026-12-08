<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price_15', 15, 2)->default(0)->after('reseller_price');
            $table->decimal('price_20', 15, 2)->default(0)->after('price_15');
            $table->decimal('price_25', 15, 2)->default(0)->after('price_20');
            $table->string('invoice_group', 20)->default('professional')->after('model_no');
        });

        Schema::table('product_categories', function (Blueprint $table) {
            $table->boolean('enable_price_15')->default(true);
            $table->boolean('enable_price_20')->default(true);
            $table->boolean('enable_price_25')->default(true);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('sales_person_name')->nullable()->after('alternate_phone');
            $table->string('marketing_person_name')->nullable()->after('sales_person_name');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('invoice_format', 20)->default('professional')->after('document_no');
            $table->string('payment_type', 20)->nullable()->after('payment_mode');
            $table->string('lead_time', 150)->nullable()->after('payment_type');
            $table->decimal('cash_discount', 15, 2)->default(0)->after('discount_total');
            $table->decimal('wooden_packing_charge', 15, 2)->default(0)->after('packing_charge');
            $table->string('sales_person_name')->nullable()->after('lead_source');
            $table->string('marketing_person_name')->nullable()->after('sales_person_name');
        });

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->string('invoice_format', 20)->default('professional')->after('document_no');
            $table->string('payment_type', 20)->nullable()->after('payment_mode');
            $table->decimal('cash_discount', 15, 2)->default(0)->after('discount_total');
            $table->decimal('wooden_packing_charge', 15, 2)->default(0)->after('packing_charge');
            $table->string('sales_person_name')->nullable()->after('lead_source');
            $table->string('marketing_person_name')->nullable()->after('sales_person_name');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->string('lead_time', 150)->nullable()->after('product_id');
            $table->text('serial_numbers')->nullable()->after('model_number');
        });

        Schema::table('proforma_invoice_items', function (Blueprint $table) {
            $table->text('serial_numbers')->nullable()->after('model_number');
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->string('proforma_prefix', 30)->nullable()->after('invoice_start_number');
            $table->unsignedInteger('proforma_start_number')->default(1)->after('proforma_prefix');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_code', 50)->nullable()->after('phone');
            $table->string('department', 100)->nullable()->after('designation');
            $table->date('date_of_joining')->nullable()->after('department');
            $table->date('date_of_birth')->nullable()->after('date_of_joining');
            $table->string('emergency_contact_name')->nullable()->after('pincode');
            $table->string('emergency_contact_phone', 30)->nullable()->after('emergency_contact_name');
            $table->string('employment_status', 30)->default('active')->after('emergency_contact_phone');
            $table->unique(['business_id', 'employee_code'], 'users_business_employee_code_unique');
        });

        Schema::create('term_conditions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('content');
            $table->string('group_name', 50)->default('general');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->index(['business_id', 'status', 'sort_order']);
        });

        Schema::create('amc_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('contract_no');
            $table->string('product_name')->nullable();
            $table->string('model_number')->nullable();
            $table->string('serial_number')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('reminder_days')->default(30);
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('status', 30)->default('active');
            $table->date('renewed_on')->nullable();
            $table->foreignId('renewed_from_id')->nullable()->constrained('amc_contracts')->nullOnDelete();
            $table->text('coverage_details')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['business_id', 'contract_no']);
            $table->index(['business_id', 'status', 'end_date']);
        });

        $domesticCategoryIds = DB::table('product_categories')
            ->where(function ($query) {
                $query->whereRaw('UPPER(name) LIKE ?', ['%DOMESTIC%'])
                    ->orWhereRaw('UPPER(name) LIKE ?', ['%COOKWARE%'])
                    ->orWhereRaw('UPPER(name) LIKE ?', ['%HOTPOT%']);
            })
            ->pluck('id');

        if ($domesticCategoryIds->isNotEmpty()) {
            DB::table('products')
                ->whereIn('category_id', $domesticCategoryIds)
                ->update(['invoice_group' => 'domestic']);
        }

        $terms = [
            ['Timeline: 4-6 weeks', 'delivery'],
            ['No warranty is applicable for these products.', 'warranty'],
            ['Warranty: Please refer to the warranty terms before purchase.', 'warranty'],
            ['Warranty period: 6 months from the date of purchase. The warranty covers only the Keypad and Motherboard. All other spare parts and repairs will be charged at actual cost. Applicable model numbers: 111500, 111502, 111561 and 111554.', 'warranty'],
            ['Warranty period: 12 months from the date of purchase. The warranty covers only the Keypad and Motherboard. All other spare parts and repairs will be charged at actual cost. Applicable model numbers: 111598, 111569, 111597, 111570, 111550, 111551, 111552, 111553, 111562 and 111592.', 'warranty'],
            ['Warranty period: 12 months from the date of purchase. The warranty covers only the Induction Coil and Induction Controller. All other spare parts and repairs will be charged at actual cost. Applicable to all Aeonic Induction Table Top models and Aeonic Bulk Cooking Equipment.', 'warranty'],
            ['Payment terms: 50% advance before production and the remaining 50% before dispatch.', 'payment'],
            ['Payment terms: 100% advance payment before dispatch.', 'payment'],
            ['Payments should be made within 30 days; otherwise interest at 24% will be charged.', 'payment'],
            ['We shall not be responsible for loss or damage in transit.', 'general'],
            ['Any complaints or apparent defects must be reported within 3 days of delivery.', 'general'],
            ['Goods once sold will not be accepted for return or exchange.', 'general'],
            ['Once an order enters production, it cannot be cancelled or refunded.', 'general'],
            ['Transportation charges shall be borne by the customer (To-Pay basis).', 'charges'],
            ['Freight charges are extra at actuals.', 'charges'],
            ['Installation charges are extra at actuals.', 'charges'],
            ['Wooden packing charges will be extra as applicable.', 'charges'],
            ['Food, travel, accommodation, and service support are extra as applicable.', 'charges'],
        ];

        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            foreach ($terms as $index => [$content, $group]) {
                DB::table('term_conditions')->insert([
                    'business_id' => $businessId,
                    'title' => 'Term '.($index + 1),
                    'content' => $content,
                    'group_name' => $group,
                    'sort_order' => $index + 1,
                    'status' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('branches')->orderBy('id')->each(function ($branch) {
            $identity = strtoupper(trim(($branch->code ?? '').' '.($branch->name ?? '')));
            $isChennai = str_contains($identity, 'CHENNAI') || preg_match('/\b(CH|CHE|CHN)\b/', $identity);
            $isCoimbatore = str_contains($identity, 'COIMBATORE') || preg_match('/\b(CB|CBE)\b/', $identity);

            if (! $isChennai && ! $isCoimbatore) {
                return;
            }

            $prefix = $isChennai ? 'NGP-CH' : 'NGP-CB';
            $invoiceStart = $isChennai ? 33 : 61;

            DB::table('branches')->where('id', $branch->id)->update([
                'invoice_prefix' => $prefix,
                'invoice_start_number' => max((int) ($branch->invoice_start_number ?? 1), $invoiceStart),
                'proforma_prefix' => $prefix,
                'proforma_start_number' => 1,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amc_contracts');
        Schema::dropIfExists('term_conditions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_business_employee_code_unique');
            $table->dropColumn([
                'employee_code', 'department', 'date_of_joining', 'date_of_birth',
                'emergency_contact_name', 'emergency_contact_phone', 'employment_status',
            ]);
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['proforma_prefix', 'proforma_start_number']);
        });

        Schema::table('proforma_invoice_items', function (Blueprint $table) {
            $table->dropColumn('serial_numbers');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn(['lead_time', 'serial_numbers']);
        });

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_format', 'payment_type', 'cash_discount', 'wooden_packing_charge',
                'sales_person_name', 'marketing_person_name',
            ]);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_format', 'payment_type', 'lead_time', 'cash_discount', 'wooden_packing_charge',
                'sales_person_name', 'marketing_person_name',
            ]);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['sales_person_name', 'marketing_person_name']);
        });

        Schema::table('product_categories', function (Blueprint $table) {
            $table->dropColumn(['enable_price_15', 'enable_price_20', 'enable_price_25']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price_15', 'price_20', 'price_25', 'invoice_group']);
        });
    }
};
