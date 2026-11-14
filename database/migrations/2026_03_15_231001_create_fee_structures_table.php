<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description', 500)->nullable();

            // Fees per billing frequency
            $table->decimal('amount_monthly', 8, 2)->default(0.00);
            $table->decimal('amount_quarterly', 8, 2)->default(0.00);
            $table->decimal('amount_halfyearly', 8, 2)->default(0.00);
            $table->decimal('amount_yearly', 8, 2)->default(0.00);

            // Validity
            $table->date('valid_from');
            $table->date('valid_to')->nullable();

            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['department_id', 'is_active', 'valid_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_structures');
    }
};
