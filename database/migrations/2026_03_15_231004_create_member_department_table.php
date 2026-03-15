<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_department', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_structure_id')->constrained()->cascadeOnDelete();

            $table->date('joined_at');
            $table->date('left_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['member_id', 'department_id', 'left_at']);
            $table->index(['department_id', 'left_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_department');
    }
};
