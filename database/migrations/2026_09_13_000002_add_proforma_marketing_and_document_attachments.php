<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('proforma_invoices') && ! Schema::hasColumn('proforma_invoices', 'marketing_person_id')) {
            Schema::table('proforma_invoices', function (Blueprint $table) {
                $table->foreignId('marketing_person_id')
                    ->nullable()
                    ->after('marketer_id')
                    ->constrained('marketing_people')
                    ->nullOnDelete();
                $table->index(
                    ['business_id', 'marketing_person_id', 'document_date'],
                    'proforma_marketing_report_idx'
                );
            });
        }

        if (! Schema::hasTable('document_attachments')) {
            Schema::create('document_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained()->cascadeOnDelete();
                $table->string('attachable_type');
                $table->unsignedBigInteger('attachable_id');
                $table->string('original_name');
                $table->string('storage_path', 1000);
                $table->string('mime_type', 100)->default('application/pdf');
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->unsignedInteger('sort_order')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(
                    ['attachable_type', 'attachable_id', 'sort_order'],
                    'document_attachments_document_idx'
                );
                $table->index(['business_id', 'created_at'], 'document_attachments_business_idx');
            });
        }

        $this->addIndex('invoices', ['business_id', 'invoice_format', 'document_date'], 'invoices_item_type_report_idx');
        $this->addIndex('invoices', ['business_id', 'dealer_id', 'document_date'], 'invoices_dealer_sales_report_idx');
    }

    public function down(): void
    {
        $this->dropIndex('invoices', 'invoices_dealer_sales_report_idx');
        $this->dropIndex('invoices', 'invoices_item_type_report_idx');

        Schema::dropIfExists('document_attachments');

        if (Schema::hasTable('proforma_invoices') && Schema::hasColumn('proforma_invoices', 'marketing_person_id')) {
            Schema::table('proforma_invoices', function (Blueprint $table) {
                $table->dropIndex('proforma_marketing_report_idx');
                $table->dropConstrainedForeignId('marketing_person_id');
            });
        }
    }

    private function addIndex(string $tableName, array $columns, string $name): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }

        $existing = collect(Schema::getIndexes($tableName))->pluck('name');
        if (! $existing->contains($name)) {
            Schema::table($tableName, fn (Blueprint $table) => $table->index($columns, $name));
        }
    }

    private function dropIndex(string $tableName, string $name): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }

        $existing = collect(Schema::getIndexes($tableName))->pluck('name');
        if ($existing->contains($name)) {
            Schema::table($tableName, fn (Blueprint $table) => $table->dropIndex($name));
        }
    }
};
