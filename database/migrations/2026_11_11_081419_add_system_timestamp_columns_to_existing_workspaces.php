<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('workspaces')->orderBy('id')->each(function ($workspace) {
            foreach ([
                [
                    'label' => 'Created At',
                    'key' => 'created_at',
                    'sort_order' => 9998,
                ],
                [
                    'label' => 'Updated At',
                    'key' => 'updated_at',
                    'sort_order' => 9999,
                ],
            ] as $column) {
                $exists = DB::table('workspace_columns')
                    ->where('workspace_id', $workspace->id)
                    ->where('key', $column['key'])
                    ->exists();

                if (!$exists) {
                    DB::table('workspace_columns')->insert([
                        'workspace_id' => $workspace->id,
                        'label' => $column['label'],
                        'key' => $column['key'],
                        'type' => 'date',
                        'is_unique' => false,
                        'is_required' => false,
                        'is_visible' => false,
                        'is_system' => true,
                        'sort_order' => $column['sort_order'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        DB::table('workspace_columns')
            ->where('is_system', true)
            ->whereIn('key', ['created_at', 'updated_at'])
            ->delete();
    }
};
