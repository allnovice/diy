<?php

namespace App\Http\Controllers;

use App\Models\RecordFile;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaces = $request->user()
            ->workspaces()
            ->with(['columns'])
            ->withCount('records')
            ->orderBy('name')
            ->get();

        return Inertia::render('Workspaces/Index', [
            'workspaces' => $workspaces,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Workspaces/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'identifier_label' => ['required', 'string', 'max:100'],
            'identifier_type' => [
                'required',
                'in:manual,sequential,prefix_sequential,date_sequential,prefix_date_sequential,random,uuid,prefix_random',
            ],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $workspace = Workspace::create([
                'user_id' => $request->user()->id,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'identifier_type' => $validated['identifier_type'],
            ]);

            // Unique identifier column
            $workspace->columns()->create([
                'label' => $validated['identifier_label'],
                'key' => Str::slug($validated['identifier_label'], '_'),
                'type' => 'text',
                'is_unique' => true,
                'is_required' => true,
                'sort_order' => 0,
            ]);

            // System timestamp columns
            $workspace->columns()->create([
                'label' => 'Created At',
                'key' => 'created_at',
                'type' => 'date',
                'is_visible' => false,
                'is_system' => true,
                'sort_order' => 9998,
            ]);

            $workspace->columns()->create([
                'label' => 'Updated At',
                'key' => 'updated_at',
                'type' => 'date',
                'is_visible' => false,
                'is_system' => true,
                'sort_order' => 9999,
            ]);

        });

        return redirect()->route('dashboard');
    }

    public function update(Request $request, Workspace $workspace): RedirectResponse
    {
        abort_unless($workspace->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'qr_enabled' => ['required', 'boolean'],

            'qr_settings' => ['required', 'array'],
            'qr_settings.success_actions' => ['required', 'array'],

            'qr_settings.success_actions.*.column_key' => [
                'required',
                'string',
                Rule::exists('workspace_columns', 'key')
                    ->where('workspace_id', $workspace->id)
                    ->where('is_system', false)
                    ->where('is_unique', false),
            ],

            'qr_settings.success_actions.*.operation' => [
                'required',
                'string',
                'in:set_value,set_true,set_false,current_date,clear_value',
            ],

            'qr_settings.success_actions.*' => [
                function ($attribute, $value, $fail) use ($workspace) {
                    $column = $workspace->columns()
                        ->where('key', $value['column_key'] ?? '')
                        ->first();

                    if (! $column) {
                        return;
                    }

                    $operation = $value['operation'] ?? '';

                    $allowed = match ($column->type) {
                        'text', 'number' => ['set_value', 'clear_value'],
                        'date' => ['current_date', 'clear_value'],
                        'boolean' => ['set_true', 'set_false'],
                        default => [],
                    };

                    if (! in_array($operation, $allowed, true)) {
                        $fail('This operation is not compatible with the selected column.');
                    }
                },
            ],

            'qr_settings.success_actions.*.value' => [
                'nullable',
            ],
        ]);

        $workspace->update($validated);

        return back()->with('success', 'Workspace updated successfully.');
    }

    public function show(Request $request, Workspace $workspace): Response
    {
        abort_unless($workspace->user_id === $request->user()->id, 403);

        return Inertia::render('Workspaces/Show', [
            'workspace' => $workspace->load('columns'),
        ]);
    }

    public function destroy(Request $request, Workspace $workspace): RedirectResponse
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        DB::transaction(function () use ($workspace) {
            $paths = RecordFile::whereHas(
                'record',
                fn ($query) => $query->where('workspace_id', $workspace->id)
            )->pluck('path');

            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }

            $workspace->delete();
        });

        return redirect()->route('workspaces.index')
            ->with('success', 'Workspace deleted successfully.');
    }
}
