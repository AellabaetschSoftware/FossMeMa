<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('member_number', 50)->unique();

            // Persoenliche Daten
            $table->string('salutation', 20)->nullable();
            $table->string('title', 50)->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->date('date_of_birth')->nullable();
            $table->char('gender', 1)->nullable();

            // Adresse
            $table->string('street')->nullable();
            $table->string('house_number', 20)->nullable();
            $table->string('zip_code', 10)->nullable();
            $table->string('city')->nullable();
            $table->string('country', 2)->nullable()->default('DE');

            // Kontakt
            $table->string('phone', 50)->nullable();
            $table->string('mobile', 50)->nullable();
            $table->string('email')->nullable();

            // Mitgliedschaft
            $table->date('entry_date');
            $table->date('exit_date')->nullable();
            $table->string('exit_reason', 500)->nullable();
            $table->enum('status', ['active', 'passive', 'exited', 'deceased'])->default('active');

            // Abrechnung
            $table->enum('billing_cycle', ['monthly', 'quarterly', 'halfyearly', 'yearly'])->default('yearly');

            // Meta
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index(['last_name', 'first_name']);
            $table->index('entry_date');
            $table->index(['billing_cycle', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
