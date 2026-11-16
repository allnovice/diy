<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('record_files', function (Blueprint $table) {
            $table->id();

            $table->foreignId('record_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('workspace_column_id')
                ->constrained('workspace_columns')
                ->cascadeOnDelete();

            $table->string('original_name');
            $table->string('stored_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->string('path');

            $table->timestamps();

            $table->index(['record_id', 'workspace_column_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('record_files');
    }
};
