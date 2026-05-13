<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'business_id')) {
                $table->foreignId('business_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }

            if (!Schema::hasColumn('users', 'default_branch_id')) {
                $table->foreignId('default_branch_id')->nullable()->after('business_id')->constrained('branches')->nullOnDelete();
            }

            if (!Schema::hasColumn('users', 'is_branch_restricted')) {
                $table->boolean('is_branch_restricted')->default(false)->after('default_branch_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_branch_restricted')) {
                $table->dropColumn('is_branch_restricted');
            }

            if (Schema::hasColumn('users', 'default_branch_id')) {
                $table->dropConstrainedForeignId('default_branch_id');
            }
        });
    }
};
