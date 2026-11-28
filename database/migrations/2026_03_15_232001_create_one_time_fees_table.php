<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('one_time_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->decimal('amount', 8, 2);
            $table->date('fee_date');
            $table->date('due_date')->nullable();
            $table->enum('status', ['pending', 'invoiced', 'paid', 'cancelled'])->default('pending');
            // The invoices table is created later. MySQL/MariaDB refuse a foreign key to a table that does not
            // exist yet, so there it is added by 2026_03_15_232004_add_invoice_foreign_key_to_one_time_fees.
            // SQLite allows the reference, so it stays inline there.
            $invoice = $table->foreignId('invoice_id')->nullable();
            if (DB::getDriverName() === 'sqlite') {
                $invoice->constrained()->nullOnDelete();
            }
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('one_time_fees');
    }
};
