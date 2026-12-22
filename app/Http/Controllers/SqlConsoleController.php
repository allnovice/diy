<?php

namespace App\Http\Controllers;

use App\Services\SqlReportingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SqlConsoleController extends Controller
{
    /** @var list<string> */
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
    ): JsonResponse {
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

    public function metadata(Request $request): JsonResponse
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
