<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marketing_people')) {
            Schema::create('marketing_people', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('mobile', 30);
                $table->string('email')->nullable();
                $table->string('employee_id', 100);
                $table->string('team')->nullable();
                $table->text('address')->nullable();
                $table->boolean('status')->default(true);
                $table->date('joining_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'employee_id'], 'marketing_people_business_employee_unique');
                $table->index(['business_id', 'status', 'name'], 'marketing_people_business_status_name_idx');
                $table->index(['business_id', 'team', 'status'], 'marketing_people_business_team_status_idx');
            });
        }

        if (Schema::hasTable('invoices') && ! Schema::hasColumn('invoices', 'marketing_person_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->foreignId('marketing_person_id')
                    ->nullable()
                    ->after('marketer_id')
                    ->constrained('marketing_people')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('businesses') && ! Schema::hasColumn('businesses', 'invoice_print_type')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->string('invoice_print_type', 20)->default('a4')->after('invoice_due_days');
            });
        }

        $this->addIndex('invoices', ['business_id', 'document_date', 'id'], 'invoices_sales_report_date_idx');
        $this->addIndex('invoices', ['business_id', 'branch_id', 'document_date'], 'invoices_sales_report_branch_idx');
        $this->addIndex('invoices', ['business_id', 'marketing_person_id', 'document_date'], 'invoices_marketing_report_idx');
        $this->addIndex('invoices', ['business_id', 'payment_status', 'status', 'document_date'], 'invoices_status_report_idx');
        $this->addIndex('invoices', ['business_id', 'customer_id', 'document_date'], 'invoices_customer_report_idx');
        $this->addIndex('invoice_items', ['invoice_id', 'product_id', 'product_type'], 'invoice_items_report_filter_idx');
        $this->addIndex('customers', ['business_id', 'status', 'created_at'], 'customers_export_filter_idx');
    }

    public function down(): void
    {
        $this->dropIndex('customers', 'customers_export_filter_idx');
        $this->dropIndex('invoice_items', 'invoice_items_report_filter_idx');
        $this->dropIndex('invoices', 'invoices_customer_report_idx');
        $this->dropIndex('invoices', 'invoices_status_report_idx');
        $this->dropIndex('invoices', 'invoices_marketing_report_idx');
        $this->dropIndex('invoices', 'invoices_sales_report_branch_idx');
        $this->dropIndex('invoices', 'invoices_sales_report_date_idx');

        if (Schema::hasTable('businesses') && Schema::hasColumn('businesses', 'invoice_print_type')) {
            Schema::table('businesses', fn (Blueprint $table) => $table->dropColumn('invoice_print_type'));
        }

        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'marketing_person_id')) {
            Schema::table('invoices', fn (Blueprint $table) => $table->dropConstrainedForeignId('marketing_person_id'));
        }

        Schema::dropIfExists('marketing_people');
    }

    private function addIndex(string $tableName, array $columns, string $name): void
    {
        if (! Schema::hasTable($tableName) || collect($columns)->contains(fn (string $column) => ! Schema::hasColumn($tableName, $column))) {
            return;
        }

        $indexes = collect(Schema::getIndexes($tableName))->pluck('name');
        if ($indexes->contains($name)) {
            return;
        }

        Schema::table($tableName, fn (Blueprint $table) => $table->index($columns, $name));
    }

    private function dropIndex(string $tableName, string $name): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }

        $indexes = collect(Schema::getIndexes($tableName))->pluck('name');
        if ($indexes->contains($name)) {
            Schema::table($tableName, fn (Blueprint $table) => $table->dropIndex($name));
        }
    }
};
