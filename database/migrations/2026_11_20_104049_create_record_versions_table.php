<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('record_versions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('record_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->unsignedInteger('version_number');

            $table->json('data');

            $table->timestamps();

            $table->unique(['record_id', 'version_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('record_versions');
    }
};
