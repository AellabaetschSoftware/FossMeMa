<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correspondence_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('correspondence_log_id')->constrained('correspondence_log')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members');
            $table->string('recipient_email')->nullable();
            $table->string('recipient_name')->nullable();
            $table->enum('status', ['pending', 'sent', 'failed', 'bounced'])->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index('correspondence_log_id');
            $table->index('member_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondence_recipients');
    }
};
