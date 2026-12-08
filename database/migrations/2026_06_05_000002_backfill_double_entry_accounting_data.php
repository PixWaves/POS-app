<?php

use App\Services\AccountingPostingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('accounts') || !Schema::hasTable('transactions') || !Schema::hasTable('transaction_lines')) {
            return;
        }

        app(AccountingPostingService::class)->backfillExistingData();
    }

    public function down(): void
    {
        if (Schema::hasTable('transaction_lines')) {
            \Illuminate\Support\Facades\DB::table('transaction_lines')->delete();
        }

        if (Schema::hasTable('transactions')) {
            \Illuminate\Support\Facades\DB::table('transactions')->delete();
        }
    }
};
