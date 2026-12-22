<?php

use App\Http\Controllers\OrganizationDashboardWidgetController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\RecordFileController;
use App\Http\Controllers\RecordGroupController;
use App\Http\Controllers\SqlConsoleController;
use App\Http\Controllers\WorkspaceColumnController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceDashboardWidgetController;
use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('dashboard', function (Request $request) {
        $user = $request->user();

        $workspaces = $user->workspaces();

        if (! $workspaces->exists()) {
            return redirect()->route('workspace.create');
        }

        return Inertia::render('Dashboard', [
            'stats' => [
                'total_workspaces' => (clone $workspaces)->count(),
                'total_records' => Record::whereIn(
                    'workspace_id',
                    (clone $workspaces)->select('id')
                )->count(),
                'qr_enabled' => (clone $workspaces)
                    ->where('qr_enabled', true)
                    ->count(),
                'recent_records' => Record::whereIn(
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

    Route::get('sql-console', function () {
        return Inertia::render('SqlConsole');
    })->name('sql-console');

    Route::post(
        'sql-console/execute',
        [SqlConsoleController::class, 'execute']
    )->name('sql-console.execute');

    Route::get(
        'organization-dashboard/widgets',
        [OrganizationDashboardWidgetController::class, 'index']
    )->name('organization-dashboard.widgets.index');

    Route::post(
        'organization-dashboard/widgets',
        [OrganizationDashboardWidgetController::class, 'store']
    )->name('organization-dashboard.widgets.store');

    Route::put(
        'organization-dashboard/widgets/{widget}',
        [OrganizationDashboardWidgetController::class, 'update']
    )->name('organization-dashboard.widgets.update');

    Route::delete(
        'organization-dashboard/widgets/{widget}',
        [OrganizationDashboardWidgetController::class, 'destroy']
    )->name('organization-dashboard.widgets.destroy');

    Route::get('workspace/create', [WorkspaceController::class, 'create'])
        ->name('workspace.create');

    Route::get('workspaces', [WorkspaceController::class, 'index'])
        ->name('workspaces.index');

    Route::post('workspace', [WorkspaceController::class, 'store'])
        ->name('workspace.store');

    Route::delete('workspace/{workspace}', [WorkspaceController::class, 'destroy'])
        ->name('workspace.destroy');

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

    Route::get(
        'workspace/{workspace}/records/{record}/history',
        [RecordController::class, 'history']
    )->name('workspace.records.history');

    Route::post(
        'workspace/{workspace}/records/{record}/qr/scan',
        [RecordController::class, 'scanQr']
    )->name('workspace.records.qr.scan');

    Route::post(
        'workspace/{workspace}/records',
        [RecordController::class, 'store']
    )->name('workspace.records.store');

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

    Route::post(
        'workspace/{workspace}/records/{record}/columns/{column}/files',
        [RecordFileController::class, 'store']
    )->name('workspace.records.files.store');

    Route::get(
        'workspace/{workspace}/records/{record}/files/{recordFile}',
        [RecordFileController::class, 'download']
    )->name('workspace.records.files.download');

    Route::get(
        'workspace/{workspace}/records/{record}/files/{recordFile}/preview',
        [RecordFileController::class, 'preview']
    )->name('workspace.records.files.preview');

    Route::delete(
        'workspace/{workspace}/records/{record}/files/{recordFile}',
        [RecordFileController::class, 'destroy']
    )->name('workspace.records.files.destroy');

});

require __DIR__.'/settings.php';
