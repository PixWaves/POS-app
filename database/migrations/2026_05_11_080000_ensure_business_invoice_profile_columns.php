<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            if (!Schema::hasColumn('businesses', 'invoice_due_days')) {
                $table->unsignedInteger('invoice_due_days')->default(0);
            }

            if (!Schema::hasColumn('businesses', 'invoice_footer')) {
                $table->text('invoice_footer')->nullable();
            }

            if (!Schema::hasColumn('businesses', 'invoice_terms')) {
                $table->text('invoice_terms')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            foreach (['invoice_terms', 'invoice_footer', 'invoice_due_days'] as $column) {
                if (Schema::hasColumn('businesses', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
