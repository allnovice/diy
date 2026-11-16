<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceColumnController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\WorkspaceDashboardWidgetController;
use App\Http\Controllers\RecordGroupController;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

Route::get('dashboard', function (\Illuminate\Http\Request $request) {
    $user = $request->user();

    $workspaces = $user->workspaces();

    if (! $workspaces->exists()) {
        return redirect()->route('workspace.create');
    }

    return \Inertia\Inertia::render('Dashboard', [
    'stats' => [
        'total_workspaces' => (clone $workspaces)->count(),
        'total_records' => \App\Models\Record::whereIn(
            'workspace_id',
            (clone $workspaces)->select('id')
        )->count(),
        'qr_enabled' => (clone $workspaces)
            ->where('qr_enabled', true)
            ->count(),
        'recent_records' => \App\Models\Record::whereIn(
            'workspace_id',
            (clone $workspaces)->select('id')
        )->where('created_at', '>=', now()->subDays(7))->count(),
    ],
    'workspaces' => (clone $workspaces)
        ->withCount('records')
        ->orderBy('name')
        ->get(),
]);
})->name('dashboard');

Route::get('workspace/create', [WorkspaceController::class, 'create'])
    ->name('workspace.create');

Route::get('workspaces', [WorkspaceController::class, 'index'])
    ->name('workspaces.index');

Route::post('workspace', [WorkspaceController::class, 'store'])
    ->name('workspace.store');

Route::get('workspace/{workspace}', [RecordController::class, 'index'])
    ->name('workspace.show');

Route::get(
    'workspace/{workspace}/dashboard',
    [RecordController::class, 'dashboard']
)->name('workspace.dashboard');

Route::post(
    'workspace/{workspace}/dashboard/widgets',
    [WorkspaceDashboardWidgetController::class, 'store']
)->name('workspace.dashboard.widgets.store');

Route::put(
    'workspace/{workspace}/dashboard/widgets/{widget}',
    [WorkspaceDashboardWidgetController::class, 'update']
)->name('workspace.dashboard.widgets.update');

Route::delete(
    'workspace/{workspace}/dashboard/widgets/{widget}',
    [WorkspaceDashboardWidgetController::class, 'destroy']
)->name('workspace.dashboard.widgets.destroy');

Route::patch('workspace/{workspace}', [WorkspaceController::class, 'update'])
    ->name('workspace.update');

Route::post('workspace/{workspace}/columns', [WorkspaceColumnController::class, 'store'])
    ->name('workspace.columns.store');

Route::patch('workspace-columns/{workspaceColumn}', [WorkspaceColumnController::class, 'update'])
    ->name('workspace.columns.update');

Route::delete('workspace-columns/{workspaceColumn}', [WorkspaceColumnController::class, 'destroy'])
    ->name('workspace.columns.destroy');

Route::post('workspace/{workspace}/columns/reorder', [WorkspaceColumnController::class, 'reorder'])
    ->name('workspace.columns.reorder');

Route::get('workspace/{workspace}/template', [RecordController::class, 'template'])
    ->name('workspace.template');

Route::post('workspace/{workspace}/import', [RecordController::class, 'import'])
    ->name('workspace.import');

Route::post('workspace/{workspace}/check-duplicates', [RecordController::class, 'checkDuplicates'])
    ->name('workspace.check-duplicates');

Route::get('workspace/{workspace}/export', [RecordController::class, 'export'])
    ->name('workspace.export');

Route::get(
    'workspace/{workspace}/records/{record}/qr',
    [RecordController::class, 'qr']
)->name('workspace.records.qr');

Route::post(
    'workspace/{workspace}/records/{record}/qr/scan',
    [RecordController::class, 'scanQr']
)->name('workspace.records.qr.scan');

Route::patch(
    'workspace/{workspace}/records/{record}',
    [RecordController::class, 'update']
)->name('workspace.records.update');

Route::delete(
    'workspace/{workspace}/records/{record}',
    [RecordController::class, 'destroy']
)->name('workspace.records.destroy');

Route::post(
    'workspace/{workspace}/groups',
    [RecordGroupController::class, 'store']
)->name('workspace.groups.store');

Route::delete(
    'workspace/{workspace}/groups/{group}',
    [RecordGroupController::class, 'destroy']
)->name('workspace.groups.destroy');

});

require __DIR__.'/settings.php';
