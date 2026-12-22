<?php

namespace App\Services\Actions;

use App\Models\Record;
use App\Models\Workspace;
use App\Models\WorkspaceColumn;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActionEngine
{
    /**
     * @param  array<string, mixed>  $action
     */
    public function execute(
        Workspace $workspace,
        Record $record,
        array $action
    ): void {
        abort_unless(
            (int) $record->workspace_id === (int) $workspace->id,
            404
        );

        $column = $workspace->columns()
            ->where('key', $action['column_key'] ?? '')
            ->first();

        if (! $column || $column->is_system || $column->is_unique) {
            throw ValidationException::withMessages([
                'action' => 'Invalid target column.',
            ]);
        }

        DB::transaction(function () use ($record, $column, $action) {
            $data = $record->data ?? [];

            $data[$column->key] = $this->resolveValue(
                $column,
                $action
            );

            $record->data = $data;
            $record->save();
        });
    }

    /**
     * @param  array<string, mixed>  $action
     */
    private function resolveValue(
        WorkspaceColumn $column,
        array $action
    ): mixed {
        $operation = $action['operation'] ?? '';

        return match ($operation) {
            'set_value' => $this->setValue($column, $action['value'] ?? null),
            'set_true' => $this->requireType($column, 'boolean', true),
            'set_false' => $this->requireType($column, 'boolean', false),
            'current_date' => $this->requireType(
                $column,
                'date',
                now()->toDateString()
            ),
            'clear_value' => $this->clearValue($column),
            default => throw ValidationException::withMessages([
                'action' => 'Unsupported action operation.',
            ]),
        };
    }

    private function setValue(
        WorkspaceColumn $column,
        mixed $value
    ): mixed {
        if (! in_array($column->type, ['text', 'number', 'select'], true)) {
            throw ValidationException::withMessages([
                'action' => 'Set value is not supported for this column type.',
            ]);
        }

        if ($value === null) {
            throw ValidationException::withMessages([
                'action' => 'A value is required.',
            ]);
        }

        if ($column->type === 'number') {
            if (! is_numeric($value)) {
                throw ValidationException::withMessages([
                    'action' => 'A valid number is required.',
                ]);
            }

            return $value;
        }

        return (string) $value;
    }

    private function requireType(
        WorkspaceColumn $column,
        string $type,
        mixed $value
    ): mixed {
        if ($column->type !== $type) {
            throw ValidationException::withMessages([
                'action' => "This operation requires a {$type} column.",
            ]);
        }

        return $value;
    }

    private function clearValue(WorkspaceColumn $column): mixed
    {
        if (! in_array($column->type, ['text', 'number', 'date', 'select'], true)) {
            throw ValidationException::withMessages([
                'action' => 'Clear value is not supported for this column type.',
            ]);
        }

        return null;
    }
}
