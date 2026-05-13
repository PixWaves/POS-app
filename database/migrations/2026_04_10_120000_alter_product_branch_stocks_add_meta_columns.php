<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_branch_stocks', function (Blueprint $table) {
            if (!Schema::hasColumn('product_branch_stocks', 'branch_code_snapshot')) {
                $table->string('branch_code_snapshot', 50)->nullable()->after('branch_id');
            }

            if (!Schema::hasColumn('product_branch_stocks', 'updated_by')) {
                $table->unsignedBigInteger('updated_by')->nullable()->after('spares_qty');
            }

            if (!Schema::hasColumn('product_branch_stocks', 'last_movement_at')) {
                $table->dateTime('last_movement_at')->nullable()->after('updated_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_branch_stocks', function (Blueprint $table) {
            $drop = [];

            foreach (['branch_code_snapshot', 'updated_by', 'last_movement_at'] as $column) {
                if (Schema::hasColumn('product_branch_stocks', $column)) {
                    $drop[] = $column;
                }
            }

            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};