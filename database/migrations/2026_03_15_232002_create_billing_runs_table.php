<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_runs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('billing_cycle', ['monthly', 'quarterly', 'halfyearly', 'yearly']);
            $table->date('period_from');
            $table->date('period_to');
            $table->date('due_date');
            $table->date('execution_date')->nullable();
            $table->enum('status', ['draft', 'preview', 'confirmed', 'executed', 'cancelled'])->default('draft');
            $table->boolean('include_one_time_fees')->default(true);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->integer('total_members')->default(0);
            $table->decimal('total_sepa_amount', 10, 2)->default(0);
            $table->decimal('total_cash_amount', 10, 2)->default(0);
            $table->decimal('total_transfer_amount', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'period_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_runs');
    }
};
