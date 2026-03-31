<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correspondence_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->nullable()->constrained('templates')->nullOnDelete();
            $table->enum('type', ['email', 'letter']);
            $table->string('subject')->nullable();
            $table->longText('body_snapshot')->nullable();
            $table->integer('recipient_count')->default(0);
            $table->enum('status', ['draft', 'processing', 'sent', 'partially_sent', 'failed'])->default('draft');
            $table->foreignId('sent_by')->constrained('users');
            $table->timestamp('sent_at')->nullable();
            $table->string('pdf_file_path', 500)->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondence_log');
    }
};
