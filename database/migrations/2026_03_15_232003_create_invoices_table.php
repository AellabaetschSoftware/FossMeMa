<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_number', 50)->unique();
            $table->decimal('total_amount', 8, 2);
            $table->decimal('paid_amount', 8, 2)->default(0);
            $table->enum('status', ['open', 'paid', 'partial', 'overdue', 'cancelled', 'refunded'])->default('open');
            $table->enum('payment_method', ['sepa_debit', 'bank_transfer', 'cash']);
            $table->date('due_date');
            $table->date('paid_date')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index('billing_run_id');
            $table->index(['member_id', 'status']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
