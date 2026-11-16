<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspace_dashboard_widgets', function (Blueprint $table) {
            $table->string('aggregation')->default('count');
            $table->string('group_by_column')->nullable();
            $table->string('date_grouping')->default('month');
        });
    }

    public function down(): void
    {
        Schema::table('workspace_dashboard_widgets', function (Blueprint $table) {
            $table->dropColumn([
                'aggregation',
                'group_by_column',
                'date_grouping',
            ]);
        });
    }
};
