<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoice_collection_followups')) {
            return;
        }

        Schema::create('invoice_collection_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('contact_status', 40)->default('contacted');
            $table->text('feedback');
            $table->dateTime('contacted_at');
            $table->date('next_follow_up_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['business_id', 'branch_id', 'next_follow_up_date'], 'collection_followup_queue_idx');
            $table->index(['invoice_id', 'contacted_at'], 'collection_followup_invoice_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_collection_followups');
    }
};
