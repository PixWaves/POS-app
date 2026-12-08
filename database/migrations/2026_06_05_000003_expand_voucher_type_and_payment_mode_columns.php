<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vouchers')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE vouchers MODIFY COLUMN type VARCHAR(20) NOT NULL");
            DB::statement("ALTER TABLE vouchers MODIFY COLUMN payment_mode VARCHAR(20) NULL");
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('vouchers')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE vouchers MODIFY COLUMN type ENUM('income','expense') NOT NULL");
            DB::statement("ALTER TABLE vouchers MODIFY COLUMN payment_mode ENUM('cash','bank','upi') NOT NULL");
        }
    }
};
