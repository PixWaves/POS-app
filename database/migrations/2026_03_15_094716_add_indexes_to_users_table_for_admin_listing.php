<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('business_id');
            $table->index('created_by');
            $table->index('email');
            $table->index('username');
            $table->index(['business_id', 'created_by']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['business_id']);
            $table->dropIndex(['created_by']);
            $table->dropIndex(['email']);
            $table->dropIndex(['username']);
            $table->dropIndex(['business_id', 'created_by']);
        });
    }
};
