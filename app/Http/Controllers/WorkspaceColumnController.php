<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Models\WorkspaceColumn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkspaceColumnController extends Controller
{
    public function store(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorizeWorkspace($request, $workspace);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['text', 'number', 'date', 'boolean', 'file'])],

            'settings' => ['sometimes', 'array'],

            'settings.accepted_types' => [
                'required_if:type,file',
                'array',
                'min:1',
            ],
            'settings.accepted_types.*' => [
                'required',
                Rule::in(['pdf', 'jpg', 'jpeg', 'png']),
            ],
            'settings.max_size' => [
                'required_if:type,file',
                'integer',
                'min:1',
                'max:50',
            ],

            'settings.true_label' => ['required_if:type,boolean', 'nullable', 'string', 'max:50'],
            'settings.false_label' => ['required_if:type,boolean', 'nullable', 'string', 'max:50'],
            'settings.default_value' => ['nullable', Rule::in(['', 'true', 'false'])],
        ]);

        $key = str()->slug($data['label'], '_');

        if ($workspace->columns()->where('key', $key)->exists()) {
            return back()->withErrors([
                'label' => 'A column with this name already exists.',
            ]);
        }

        $workspace->columns()->create([
            'key' => $key,
            'label' => $data['label'],
            'type' => $data['type'],
            'settings' => match ($data['type']) {
                'boolean' => $data['settings'] ?? [
                    'true_label' => 'Yes',
                    'false_label' => 'No',
                    'default_value' => '',
                ],
                'file' => $data['settings'],
                default => null,
            },
            'sort_order' => ($workspace->columns()->max('sort_order') ?? -1) + 1,
        ]);

        return back();
    }

    public function update(Request $request, WorkspaceColumn $workspaceColumn): RedirectResponse
    {
        $this->authorizeColumn($request, $workspaceColumn);

        if ($workspaceColumn->is_unique && $request->has('is_required')) {
            if (! $request->boolean('is_required')) {
                return back()->withErrors([
                    'column' => 'The unique identifier must always be required.',
                ]);
            }
        }

        if ($workspaceColumn->is_system && $request->boolean('is_required')) {
            return back()->withErrors([
                'column' => 'System columns cannot be required.',
            ]);
        }

        if ($workspaceColumn->is_system && $request->has('label')) {
            return back()->withErrors([
                'column' => 'System columns cannot be renamed.',
            ]);
        }
        if (
            $request->has('settings')
            && ! in_array($workspaceColumn->type, ['text', 'number', 'date', 'boolean', 'file'], true)
        ) {
            return back()->withErrors([
                'column' => 'Settings are not available for this column type.',
            ]);
        }

        $data = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:100'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_required' => ['sometimes', 'boolean'],

            'settings' => ['sometimes', 'array'],
            'settings.accepted_types' => ['sometimes', 'array', 'min:1'],
            'settings.accepted_types.*' => [
                'required',
                Rule::in(['pdf', 'jpg', 'jpeg', 'png']),
            ],
            'settings.max_size' => [
                'sometimes',
                'integer',
                'min:1',
                'max:50',
            ],
            'settings.format' => ['sometimes', Rule::in(['number', 'currency'])],
            'settings.currency' => [
                'sometimes',
                Rule::in(['PHP', 'USD', 'EUR', 'GBP', 'JPY', 'CAD', 'AUD', 'SGD']),
            ],
            'settings.decimals' => ['sometimes', 'integer', 'between:0,4'],
            'settings.thousands_separator' => ['sometimes', 'boolean'],
            'settings.true_label' => ['sometimes', 'string', 'max:50'],
            'settings.false_label' => ['sometimes', 'string', 'max:50'],
            'settings.default_value' => ['sometimes', 'nullable', Rule::in(['', 'true', 'false'])],
            'settings.alignment' => ['sometimes', Rule::in(['left', 'center', 'right'])],
            'settings.header_alignment' => ['sometimes', Rule::in(['left', 'center', 'right'])],
            'settings.date_format' => [
                'sometimes',
                Rule::in([
                    'MM-DD-YYYY',
                    'YYYY-MM-DD',
                    'MM/DD/YYYY',
                    'DD/MM/YYYY',
                    'MMM D, YYYY',
                    'MMMM D, YYYY',
                    'D MMMM YYYY',
                ]),
            ],
        ]);

        $workspaceColumn->update($data);

        return back();
    }

    public function destroy(Request $request, WorkspaceColumn $workspaceColumn): RedirectResponse
    {
        $this->authorizeColumn($request, $workspaceColumn);

        if ($workspaceColumn->is_system) {
            return back()->withErrors([
                'column' => 'System columns cannot be deleted.',
            ]);
        }

        if ($workspaceColumn->is_unique) {
            return back()->withErrors([
                'column' => 'The unique identifier column cannot be deleted.',
            ]);
        }

        DB::transaction(function () use ($workspaceColumn) {
            $workspaceColumn->workspace->records()->each(function ($record) use ($workspaceColumn) {
                $data = $record->data ?? [];
                unset($data[$workspaceColumn->key]);
                $record->update(['data' => $data]);
            });

            $workspaceColumn->delete();
        });

        return back();
    }

    public function reorder(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorizeWorkspace($request, $workspace);

        $data = $request->validate([
            'columns' => ['required', 'array'],
            'columns.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('workspace_columns', 'id')
                    ->where('workspace_id', $workspace->id),
            ],
        ]);

        if (count($data['columns']) !== $workspace->columns()->count()) {
            return back()->withErrors([
                'columns' => 'The column list is incomplete.',
            ]);
        }

        DB::transaction(function () use ($data, $workspace) {
            foreach ($data['columns'] as $position => $id) {
                $workspace->columns()
                    ->where('id', $id)
                    ->update(['sort_order' => $position]);
            }
        });

        return back();
    }

    private function authorizeWorkspace(Request $request, Workspace $workspace): void
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );
    }

    private function authorizeColumn(Request $request, WorkspaceColumn $column): void
    {
        abort_unless(
            (int) $column->workspace->user_id === (int) $request->user()->id,
            404
        );
    }
}
