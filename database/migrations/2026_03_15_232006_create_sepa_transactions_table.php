<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sepa_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sepa_export_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 8, 2);
            $table->string('mandate_reference', 35);
            $table->date('mandate_date');
            $table->enum('sequence_type', ['FRST', 'RCUR', 'OOFF', 'FNAL']);
            $table->string('end_to_end_id', 35);
            $table->string('remittance_info', 140);
            $table->enum('status', ['pending', 'success', 'returned', 'rejected'])->default('pending');
            $table->string('return_reason')->nullable();
            $table->date('return_date')->nullable();
            $table->timestamps();

            $table->index('sepa_export_id');
            $table->index('invoice_id');
            $table->index('mandate_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sepa_transactions');
    }
};
