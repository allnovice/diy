<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('records', function (Blueprint $table) {
            $table->uuid('qr_token')->nullable()->unique();
        });
        DB::table('records')
            ->whereNull('qr_token')
            ->orderBy('id')
            ->chunkById(100, function ($records) {
                foreach ($records as $record) {
                    DB::table('records')
                        ->where('id', $record->id)
                        ->update(['qr_token' => (string) Str::uuid()]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('records', function (Blueprint $table) {
            $table->dropColumn('qr_token');
        });
    }
};
