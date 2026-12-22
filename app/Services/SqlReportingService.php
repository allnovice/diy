<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDO;
use PHPSQLParser\PHPSQLParser;

class SqlReportingService
{
    private const MAX_ROWS_PER_TABLE = 5000;

    private const MAX_TOTAL_ROWS = 20000;

    private const MAX_RESULT_ROWS = 500;

    /** @var list<string> */
    private array $allowedTables = [
        'workspaces',
        'records',
        'workspace_columns',
        'record_groups',
        'record_files',
        'record_versions',
    ];

    /**
     * @return array{
     *     columns: list<int|string>,
     *     rows: list<array<string, mixed>>,
     *     row_count: int
     * }
     */
    public function execute(int $userId, string $sql): array
    {
        $sql = trim($sql);

        if ($sql === '' || strlen($sql) > 5000) {
            $this->reject('Query is empty or exceeds 5000 characters.');
        }

        // Permit one optional trailing semicolon only.
        $sql = rtrim($sql);

        if (str_ends_with($sql, ';')) {
            $sql = substr($sql, 0, -1);
        }

        if (str_contains($sql, ';')) {
            $this->reject('Multiple SQL statements are not supported.');
        }

        $this->validateQuery($sql);

        $pdo = new PDO('sqlite::memory:');

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->populateSnapshot($pdo, $userId);

        // Prevent modifications to the temporary reporting database.
        $pdo->exec('PRAGMA query_only = ON');

        $statement = $pdo->prepare($sql);
        $statement->execute();

        $rows = [];
        $columns = [];

        for ($i = 0; $i <= self::MAX_RESULT_ROWS; $i++) {
            $row = $statement->fetch();

            if ($row === false) {
                break;
            }

            if ($i === 0) {
                $columns = array_keys($row);
            }

            if ($i === self::MAX_RESULT_ROWS) {
                $this->reject(
                    'Result exceeds 500 rows. Add a LIMIT clause.'
                );
            }

            $rows[] = $row;
        }

        return [
            'columns' => $columns,
            'rows' => $rows,
            'row_count' => count($rows),
        ];
    }

    private function validateQuery(string $sql): void
    {
        try {
            $parser = new PHPSQLParser($sql, true);
            $parsed = $parser->parsed;
        } catch (\Throwable $e) {
            $this->reject('Invalid SQL syntax: '.$e->getMessage());
        }

        if (! isset($parsed['SELECT'])) {
            $this->reject('Only SELECT queries are supported.');
        }

        $allowedClauses = [
            'SELECT',
            'FROM',
            'WHERE',
            'GROUP',
            'HAVING',
            'ORDER',
            'LIMIT',
            'UNION',
        ];

        foreach (array_keys($parsed) as $clause) {
            if (
                ! is_string($clause)
                || ! in_array(strtoupper($clause), $allowedClauses, true)
            ) {
                $this->reject(
                    "SQL clause {$clause} is not currently supported."
                );
            }
        }

        $this->validateTableReferences($parsed);
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function validateTableReferences(array $node): void
    {
        foreach ($node as $key => $value) {
            if (! is_array($value)) {
                continue;
            }

            if (($value['expr_type'] ?? null) === 'table') {
                $table = strtolower($value['table'] ?? '');

                if (! in_array($table, $this->allowedTables, true)) {
                    $this->reject(
                        "Table '{$table}' is not available in SQL Console."
                    );
                }
            }

            $this->validateTableReferences($value);
        }
    }

    private function populateSnapshot(PDO $pdo, int $userId): void
    {
        $workspaceQuery = DB::table('workspaces')
            ->where('user_id', $userId);

        $workspaceCount = (clone $workspaceQuery)->count();

        $workspaceRows = $workspaceQuery
            ->limit(self::MAX_ROWS_PER_TABLE + 1)
            ->get([
                'id',
                'user_id',
                'name',
                'description',
                'identifier_type',
                'qr_enabled',
                'created_at',
                'updated_at',
            ]);

        if ($workspaceRows->count() > self::MAX_ROWS_PER_TABLE) {
            $this->reject('Workspace snapshot exceeds the row limit.');
        }

        $workspaceIds = $workspaceRows->pluck('id')->all();

        $this->createTable($pdo, 'workspaces', $workspaceRows);

        if (empty($workspaceIds)) {
            foreach ([
                'records',
                'workspace_columns',
                'record_groups',
                'record_files',
                'record_versions',
            ] as $table) {
                $this->createTable($pdo, $table, collect());
            }

            return;
        }

        $records = DB::table('records')
            ->whereIn('workspace_id', $workspaceIds)
            ->limit(self::MAX_ROWS_PER_TABLE + 1)
            ->get([
                'id',
                'workspace_id',
                'group_id',
                'data',
                'created_at',
                'updated_at',
            ]);

        $this->checkLimit($records, 'records');

        $recordIds = $records->pluck('id')->all();

        $columns = DB::table('workspace_columns')
            ->whereIn('workspace_id', $workspaceIds)
            ->limit(self::MAX_ROWS_PER_TABLE + 1)
            ->get([
                'id',
                'workspace_id',
                'label',
                'key',
                'type',
                'is_unique',
                'is_required',
                'is_visible',
                'is_system',
                'sort_order',
                'created_at',
                'updated_at',
            ]);

        $this->checkLimit($columns, 'workspace_columns');

        $groups = DB::table('record_groups')
            ->whereIn('workspace_id', $workspaceIds)
            ->limit(self::MAX_ROWS_PER_TABLE + 1)
            ->get([
                'id',
                'workspace_id',
                'created_at',
                'updated_at',
            ]);

        $this->checkLimit($groups, 'record_groups');

        $this->createTable($pdo, 'records', $records);
        $this->createTable($pdo, 'workspace_columns', $columns);
        $this->createTable($pdo, 'record_groups', $groups);

        if (empty($recordIds)) {
            $this->createTable($pdo, 'record_files', collect());
            $this->createTable($pdo, 'record_versions', collect());

            return;
        }

        $files = DB::table('record_files')
            ->whereIn('record_id', $recordIds)
            ->limit(self::MAX_ROWS_PER_TABLE + 1)
            ->get([
                'id',
                'record_id',
                'workspace_column_id',
                'original_name',
                'mime_type',
                'size',
                'created_at',
                'updated_at',
            ]);

        $this->checkLimit($files, 'record_files');

        $versions = DB::table('record_versions')
            ->whereIn('record_id', $recordIds)
            ->limit(self::MAX_ROWS_PER_TABLE + 1)
            ->get([
                'id',
                'record_id',
                'version_number',
                'data',
                'created_at',
                'updated_at',
            ]);

        $this->checkLimit($versions, 'record_versions');

        $this->createTable($pdo, 'record_files', $files);
        $this->createTable($pdo, 'record_versions', $versions);

        $total = $workspaceRows->count()
            + $records->count()
            + $columns->count()
            + $groups->count()
            + $files->count()
            + $versions->count();

        if ($total > self::MAX_TOTAL_ROWS) {
            $this->reject('Reporting snapshot exceeds the total row limit.');
        }
    }

    /**
     * @param  iterable<mixed>  $rows
     */
    private function createTable(
        PDO $pdo,
        string $table,
        iterable $rows
    ): void {
        $rows = collect($rows);

        $schemas = [
            'workspaces' => [
                'id', 'user_id', 'name', 'description',
                'identifier_type', 'qr_enabled', 'created_at', 'updated_at',
            ],
            'records' => [
                'id', 'workspace_id', 'group_id', 'data',
                'created_at', 'updated_at',
            ],
            'workspace_columns' => [
                'id', 'workspace_id', 'label', 'key', 'type',
                'is_unique', 'is_required', 'is_visible', 'is_system',
                'sort_order', 'created_at', 'updated_at',
            ],
            'record_groups' => [
                'id', 'workspace_id', 'created_at', 'updated_at',
            ],
            'record_files' => [
                'id', 'record_id', 'workspace_column_id',
                'original_name', 'mime_type', 'size',
                'created_at', 'updated_at',
            ],
            'record_versions' => [
                'id', 'record_id', 'version_number', 'data',
                'created_at', 'updated_at',
            ],
        ];

        $columns = $schemas[$table];

        $integerColumns = [
            'id',
            'user_id',
            'workspace_id',
            'group_id',
            'workspace_column_id',
            'record_id',
            'qr_enabled',
            'is_unique',
            'is_required',
            'is_visible',
            'is_system',
            'sort_order',
            'size',
            'version_number',
        ];

        // Keep quoted column names for the INSERT statement below.
        $quoted = array_map(
            fn ($column) => '"'.$column.'"',
            $columns
        );

        $definitions = array_map(
            function ($column) use ($integerColumns) {
                $type = in_array($column, $integerColumns, true)
                    ? 'INTEGER'
                    : 'TEXT';

                return '"'.$column.'" '.$type;
            },
            $columns
        );

        $pdo->exec(
            'CREATE TABLE "'.$table.'" ('.
            implode(', ', $definitions).')'
        );

        if ($rows->isEmpty()) {
            return;
        }

        $placeholders = implode(
            ', ',
            array_fill(0, count($columns), '?')
        );

        $insert = $pdo->prepare(
            'INSERT INTO "'.$table.'" ('.
            implode(', ', $quoted).
            ') VALUES ('.$placeholders.')'
        );

        foreach ($rows as $row) {
            $values = [];

            foreach ($columns as $column) {
                $value = $row->{$column} ?? null;

                if (is_bool($value)) {
                    $value = (int) $value;
                } elseif (is_array($value) || is_object($value)) {
                    $value = json_encode($value);
                }

                $values[] = $value;
            }

            $insert->execute($values);
        }
    }

    /**
     * @param  Collection<int, mixed>  $rows
     */
    private function checkLimit($rows, string $table): void
    {
        if ($rows->count() > self::MAX_ROWS_PER_TABLE) {
            $this->reject(
                "The {$table} snapshot exceeds the 5000-row limit."
            );
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'query' => $message,
        ]);
    }
}
