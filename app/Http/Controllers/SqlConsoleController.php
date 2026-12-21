<?php

namespace App\Http\Controllers;

use App\Services\SqlReportingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SqlConsoleController extends Controller
{
    private array $allowedTables = [
        'workspaces',
        'workspace_columns',
        'records',
        'record_groups',
        'record_files',
        'record_versions',
    ];

    public function execute(
        Request $request,
        SqlReportingService $reporting
    ) {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:5000'],
        ]);

        return response()->json(
            $reporting->execute(
                (int) $request->user()->id,
                $validated['query']
            )
        );
    }

    public function metadata(Request $request)
    {
        $tables = collect($this->allowedTables)
            ->filter(fn ($table) => Schema::hasTable($table))
            ->values()
            ->map(fn ($table) => ['Tables' => $table]);

        return response()->json([
            'columns' => ['Tables'],
            'rows' => $tables,
            'row_count' => $tables->count(),
        ]);
    }
}
