<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foreign key one_time_fees.invoice_id -> invoices.id, added after the invoices table exists.
 *
 * The create migration of one_time_fees runs before the one of invoices; MySQL/MariaDB cannot create
 * a foreign key to a table that is not there yet. Installations that already have the constraint
 * (SQLite, or any database where it was added) are left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        if ($this->hasInvoiceForeignKey()) {
            return;
        }

        Schema::table('one_time_fees', function (Blueprint $table) {
            $table->foreign('invoice_id')->references('id')->on('invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! $this->hasInvoiceForeignKey()) {
            return;
        }

        Schema::table('one_time_fees', function (Blueprint $table) {
            $table->dropForeign(['invoice_id']);
        });
    }

    private function hasInvoiceForeignKey(): bool
    {
        foreach (Schema::getForeignKeys('one_time_fees') as $foreignKey) {
            if ($foreignKey['columns'] === ['invoice_id']) {
                return true;
            }
        }

        return false;
    }
};
