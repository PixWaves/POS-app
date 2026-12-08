<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            if (!Schema::hasColumn('branches', 'invoice_prefix')) {
                $table->string('invoice_prefix', 30)->nullable()->after('code');
            }
            if (!Schema::hasColumn('branches', 'invoice_start_number')) {
                $table->unsignedInteger('invoice_start_number')->default(1)->after('invoice_prefix');
            }
            if (!Schema::hasColumn('branches', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('gstin');
            }
            if (!Schema::hasColumn('branches', 'invoice_footer')) {
                $table->text('invoice_footer')->nullable()->after('address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            foreach (['invoice_footer', 'logo_path', 'invoice_start_number', 'invoice_prefix'] as $column) {
                if (Schema::hasColumn('branches', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
