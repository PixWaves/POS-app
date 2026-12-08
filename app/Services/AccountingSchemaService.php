<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountingSchemaService
{
    public function ensureVoucherSchema(): void
    {
        if (!Schema::hasTable('vouchers')) {
            return;
        }

        $this->ensureExtendedVoucherColumns();
        $this->ensureVoucherSourceColumns();
    }

    public function ensureInvoiceSchema(): void
    {
        if (!Schema::hasTable('invoices')) {
            return;
        }

        if (!Schema::hasColumn('invoices', 'advance_applied_amount')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->decimal('advance_applied_amount', 12, 2)->default(0)->after('paid_amount');
            });
        }
    }

    protected function ensureExtendedVoucherColumns(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $typeColumn = strtolower((string) $this->columnType('vouchers', 'type'));
        if (str_contains($typeColumn, 'enum(')) {
            DB::statement('ALTER TABLE vouchers MODIFY COLUMN type VARCHAR(20) NOT NULL');
        }

        $paymentModeColumn = strtolower((string) $this->columnType('vouchers', 'payment_mode'));
        if (str_contains($paymentModeColumn, 'enum(')) {
            DB::statement('ALTER TABLE vouchers MODIFY COLUMN payment_mode VARCHAR(20) NULL');
        }
    }

    protected function ensureVoucherSourceColumns(): void
    {
        if (!Schema::hasColumn('vouchers', 'source_type')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->string('source_type', 60)->nullable()->after('branch_id');
            });
        }

        if (!Schema::hasColumn('vouchers', 'source_id')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            });
        }

        if (!Schema::hasColumn('vouchers', 'is_system_generated')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->boolean('is_system_generated')->default(false)->after('source_id');
            });
        }
    }

    protected function columnType(string $table, string $column): ?string
    {
        $row = DB::table('information_schema.columns')
            ->select('COLUMN_TYPE')
            ->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->first();

        return $row->COLUMN_TYPE ?? null;
    }
}
