<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class WorkspaceController extends Controller
{
public function index(Request $request): Response
{
    $workspaces = $request->user()
        ->workspaces()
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
        ]);

        DB::transaction(function () use ($request, $validated) {
            $workspace = Workspace::create([
                'user_id' => $request->user()->id,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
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
}
