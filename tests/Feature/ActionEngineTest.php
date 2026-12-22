<?php

namespace Tests\Feature;

use App\Models\Record;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceColumn;
use App\Services\Actions\ActionEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ActionEngineTest extends TestCase
{
    use RefreshDatabase;

    private function createTestData(string $type): array
    {
        $user = User::factory()->create();

        $workspace = Workspace::create([
            'user_id' => $user->id,
            'name' => 'Test Workspace',
        ]);

        $column = WorkspaceColumn::create([
            'workspace_id' => $workspace->id,
            'label' => 'Test Column',
            'key' => 'test_column',
            'type' => $type,
            'is_unique' => false,
            'is_required' => false,
            'is_visible' => true,
            'is_system' => false,
            'sort_order' => 1,
        ]);

        $record = Record::create([
            'workspace_id' => $workspace->id,
            'data' => ['test_column' => 'Old Value'],
        ]);

        return [$workspace, $column, $record];
    }

    public function test_it_sets_a_text_value(): void
    {
        [$workspace, $column, $record] = $this->createTestData('text');

        app(ActionEngine::class)->execute($workspace, $record, [
            'column_key' => $column->key,
            'operation' => 'set_value',
            'value' => 'Verified',
        ]);

        $this->assertSame(
            'Verified',
            $record->fresh()->data['test_column']
        );
    }

    public function test_it_sets_a_boolean_value(): void
    {
        [$workspace, $column, $record] = $this->createTestData('boolean');

        app(ActionEngine::class)->execute($workspace, $record, [
            'column_key' => $column->key,
            'operation' => 'set_true',
        ]);

        $this->assertSame(true, $record->fresh()->data['test_column']);
    }

    public function test_it_sets_the_current_date(): void
    {
        [$workspace, $column, $record] = $this->createTestData('date');

        app(ActionEngine::class)->execute($workspace, $record, [
            'column_key' => $column->key,
            'operation' => 'current_date',
        ]);

        $this->assertSame(
            now()->toDateString(),
            $record->fresh()->data['test_column']
        );
    }

    public function test_it_clears_a_value(): void
    {
        [$workspace, $column, $record] = $this->createTestData('text');

        app(ActionEngine::class)->execute($workspace, $record, [
            'column_key' => $column->key,
            'operation' => 'clear_value',
        ]);

        $this->assertNull($record->fresh()->data['test_column']);
    }

    public function test_it_rejects_incompatible_operations(): void
    {
        [$workspace, $column, $record] = $this->createTestData('text');

        $this->expectException(
            ValidationException::class
        );

        app(ActionEngine::class)->execute($workspace, $record, [
            'column_key' => $column->key,
            'operation' => 'set_true',
        ]);
    }
}
