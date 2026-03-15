<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('business_id')->nullable()->after('id')->constrained('businesses')->nullOnDelete();
            $table->string('phone', 30)->nullable()->after('email');
            $table->boolean('status')->default(true)->after('password');
            $table->timestamp('last_login_at')->nullable()->after('email_verified_at');
            $table->foreignId('created_by')->nullable()->after('last_login_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('business_id');
            $table->dropColumn('phone');
            $table->dropColumn('status');
            $table->dropColumn('last_login_at');
            $table->dropConstrainedForeignId('created_by');
        });
    }
};
