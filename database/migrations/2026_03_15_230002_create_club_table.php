<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('club', function (Blueprint $table) {
            $table->id();

            // Allgemein
            $table->string('name');
            $table->string('short_name', 100)->nullable();
            $table->date('founding_date')->nullable();
            $table->string('registry_number', 100)->nullable();
            $table->string('registry_court')->nullable();
            $table->string('tax_number', 50)->nullable();
            $table->string('logo_path', 500)->nullable();

            // Adresse
            $table->string('street')->nullable();
            $table->string('house_number', 20)->nullable();
            $table->string('zip_code', 10)->nullable();
            $table->string('city')->nullable();
            $table->string('state', 100)->nullable();
            $table->string('country', 2)->nullable()->default('DE');

            // Kontakt
            $table->string('phone', 50)->nullable();
            $table->string('fax', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('website', 500)->nullable();

            // Verantwortliche Personen
            $table->string('chairman_name')->nullable();
            $table->string('vice_chairman_name')->nullable();
            $table->string('treasurer_name')->nullable();

            // Bankverbindung
            $table->text('iban')->nullable(); // verschlüsselt gespeichert
            $table->string('bic', 20)->nullable();
            $table->string('bank_name')->nullable();
            $table->string('account_holder')->nullable();
            $table->string('creditor_id', 35)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('club');
    }
};
