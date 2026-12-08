<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shareholders') && !Schema::hasColumn('shareholders', 'profit_allotted_amount')) {
            Schema::table('shareholders', function (Blueprint $table) {
                $table->decimal('profit_allotted_amount', 15, 2)->default(0)->after('share_amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('shareholders') && Schema::hasColumn('shareholders', 'profit_allotted_amount')) {
            Schema::table('shareholders', function (Blueprint $table) {
                $table->dropColumn('profit_allotted_amount');
            });
        }
    }
};
