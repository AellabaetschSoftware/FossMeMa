<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sepa_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_run_id')->constrained()->cascadeOnDelete();
            $table->string('message_id', 35)->unique();
            $table->string('file_name');
            $table->string('file_path', 500);
            $table->string('file_hash', 64)->nullable();
            $table->date('collection_date');
            $table->decimal('total_amount', 10, 2);
            $table->integer('transaction_count');
            $table->enum('status', ['created', 'downloaded', 'submitted', 'processed', 'rejected'])->default('created');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamps();

            $table->index('billing_run_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sepa_exports');
    }
};
