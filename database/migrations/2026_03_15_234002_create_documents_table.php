<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();

            // Polymorphic relation
            $table->string('documentable_type');
            $table->unsignedBigInteger('documentable_id');

            $table->string('file_name'); // Original name
            $table->string('file_path', 500); // Storage path
            $table->unsignedInteger('file_size'); // Bytes
            $table->string('mime_type', 100);
            $table->string('description', 500)->nullable();

            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
