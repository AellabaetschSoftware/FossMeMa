<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();

            $table->enum('payment_method', ['sepa_debit', 'bank_transfer', 'cash']);

            // Bank data (only for SEPA/bank transfer)
            $table->string('account_holder')->nullable();
            $table->text('iban')->nullable(); // AES-256 encrypted
            $table->string('bic')->nullable(); // encrypted
            $table->string('bank_name')->nullable();

            // SEPA mandate
            $table->string('mandate_reference', 35)->nullable()->unique();
            $table->date('mandate_date')->nullable();
            $table->enum('mandate_status', ['active', 'revoked', 'expired'])->nullable();
            $table->timestamp('mandate_first_used_at')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes(); // Improvement suggestion from phase 1

            $table->index(['member_id', 'is_active']);
            $table->index('mandate_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_details');
    }
};
