<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Models\Workspace;
use App\Services\Actions\ActionEngine;
use App\Services\DashboardWidgetService;
use App\Services\QrCodeService;
use App\Services\UniqueIdGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class RecordController extends Controller
{
    public function dashboard(
        Request $request,
        Workspace $workspace,
        DashboardWidgetService $widgetService
    ): InertiaResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        $workspace->load(['columns', 'dashboardWidgets']);

        $workspace->dashboardWidgets->each(function ($widget) use (
            $workspace,
            $widgetService
        ) {
            $widget->setAttribute(
                'data',
                $widgetService->calculate($workspace, $widget)
            );
        });

        return Inertia::render('Workspaces/Dashboard', [
            'workspace' => $workspace,
            'stats' => [
                'total_records' => $workspace->records()->count(),
                'recent_records' => $workspace->records()
                    ->where('created_at', '>=', now()->subDays(7))
                    ->count(),
            ],
        ]);
    }

    public function index(Request $request, Workspace $workspace): InertiaResponse
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        $search = $request->input('search');
        $sort = $request->input('sort', 'created_at');
        $direction = $request->input('direction', 'desc');
        $direction = in_array($direction, ['asc', 'desc'], true)
            ? $direction
            : 'desc';

        $sortColumn = $workspace->columns()
            ->where('key', $sort)
            ->first();

        if (! $sortColumn) {
            $sort = 'created_at';
            $direction = 'desc';
        }
        $query = $workspace->records()->with('files.column');

        if ($search) {
            $query->where(function ($q) use ($search, $workspace) {
                foreach ($workspace->columns as $column) {
                    $q->orWhereRaw(
                        'JSON_UNQUOTE(JSON_EXTRACT(data, ?)) LIKE ?',
                        ['$."'.$column->key.'"', "%{$search}%"]
                    );
                }
            });
        }

        $allRecords = $query->get();

        $sortValue = function ($record) use ($sort) {
            return in_array($sort, ['created_at', 'updated_at'], true)
                ? $record->{$sort}
                : data_get($record->data, $sort);
        };

        // Treat each group as one block.
        // Ungrouped records each become their own block.
        $blocks = $allRecords->groupBy(function ($record) {
            return $record->group_id
                ? 'group-'.$record->group_id
                : 'record-'.$record->id;
        });

        // Sort records inside each group.
        $blocks = $blocks->map(function ($block) use (
            $sortValue,
            $direction
        ) {
            return $block->sort(function ($a, $b) use (
                $sortValue,
                $direction
            ) {
                $result = $sortValue($a) <=> $sortValue($b);

                return $direction === 'desc' ? -$result : $result;
            })->values();
        });

        // Sort groups and individual records by their first record.
        $blocks = $blocks->sort(function ($a, $b) use (
            $sortValue,
            $direction
        ) {
            $result = $sortValue($a->first()) <=> $sortValue($b->first());

            return $direction === 'desc' ? -$result : $result;
        })->values();

        // Flatten blocks without separating group members.
        $sortedRecords = $blocks->flatten(1)->values();

        // Paginate without splitting groups.
        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        $pages = [];
        $pageItems = collect();
        $count = 0;
        $perPage = 25;

        foreach ($blocks as $block) {
            $blockSize = $block->count();

            if ($count > 0 && $count + $blockSize > $perPage) {
                $pages[] = $pageItems;
                $pageItems = collect();
                $count = 0;
            }

            $pageItems = $pageItems->concat($block);
            $count += $blockSize;
        }

        if ($pageItems->isNotEmpty()) {
            $pages[] = $pageItems;
        }

        $total = $sortedRecords->count();
        $lastPage = max(count($pages), 1);

        $pageItems = $pages[$currentPage - 1] ?? collect();

        $recordsPaginator = new LengthAwarePaginator(
            $pageItems->values(),
            $lastPage * $perPage,
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        return Inertia::render('Workspaces/Show', [
            'workspace' => $workspace->load('columns'),
            'records' => $recordsPaginator,
            'filters' => [
                'search' => $search,
            ],
        ]);

    }

    public function store(Request $request, Workspace $workspace, UniqueIdGenerator $idGenerator): RedirectResponse
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        $columns = $workspace->columns()
            ->where('is_system', false)
            ->where('type', '!=', 'file')
            ->orderBy('sort_order')
            ->get();

        $data = $request->validate([
            'data' => ['required', 'array'],
        ]);

        $recordData = [];

        $identifier = $columns->firstWhere('is_unique', true);

        $autoGenerateIdentifier = $workspace->identifier_type !== 'manual';

        foreach ($columns as $column) {
            $value = trim((string) ($data['data'][$column->key] ?? ''));

            if ($column->is_unique && $autoGenerateIdentifier) {
                continue;
            }

            if ($column->is_required && $value === '') {
                return back()->withErrors([
                    "data.{$column->key}" => "{$column->label} is required.",
                ]);
            }

            if ($value !== '') {
                $valid = match ($column->type) {
                    'number' => is_numeric($value),
                    'date' => strtotime($value) !== false,
                    'boolean' => in_array(strtolower($value), [
                        'yes', 'no', '1', '0', 'true', 'false',
                    ], true),
                    default => true,
                };

                if (! $valid) {
                    return back()->withErrors([
                        "data.{$column->key}" => "Invalid {$column->type} value in {$column->label}.",
                    ]);
                }
            }

            if ($column->type === 'boolean' && $value === '') {
                $default = $column->settings['default_value'] ?? '';

                if (in_array($default, ['true', 'false'], true)) {
                    $value = $default;
                }
            }

            $recordData[$column->key] = $value;
        }

        if ($identifier && $autoGenerateIdentifier) {
            $recordData[$identifier->key] = $idGenerator->generate($workspace);
        }

        if ($identifier) {
            $value = $recordData[$identifier->key] ?? '';

            $duplicate = $workspace->records()
                ->get()
                ->contains(
                    fn ($record) => trim((string) ($record->data[$identifier->key] ?? '')) === $value
                );

            if ($duplicate) {
                return back()->withErrors([
                    "data.{$identifier->key}" => 'This identifier already exists.',
                ]);
            }
        }

        $record = $workspace->records()->create([
            'data' => $recordData,
        ]);

        $record->versions()->create([
            'user_id' => $request->user()->id,
            'version_number' => 1,
            'data' => $recordData,
        ]);

        return back()
            ->with('success', 'Record created successfully.')
            ->with('created_record_id', $record->id);
    }

    public function update(Request $request, Workspace $workspace, Record $record): RedirectResponse
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            (int) $record->workspace_id === (int) $workspace->id,
            404
        );

        $data = $record->data ?? [];

        $columns = $workspace->columns()
            ->where('is_system', false)
            ->where('is_unique', false)
            ->get();

        foreach ($columns as $column) {
            if (! $request->has($column->key)) {
                continue;
            }

            $value = trim((string) $request->input($column->key));

            if ($column->is_required && $value === '') {

                return back()->withErrors([
                    $column->key => "{$column->label} is required.",
                ]);
            }

            if ($value !== '') {
                $valid = match ($column->type) {
                    'number' => is_numeric($value),
                    'date' => strtotime($value) !== false,
                    'boolean' => in_array(strtolower($value), [
                        'yes', 'no', '1', '0', 'true', 'false',
                    ], true),
                    default => true,
                };

                if (! $valid) {
                    return back()->withErrors([
                        $column->key => "Invalid {$column->type} value in {$column->label}.",
                    ]);
                }
            }

            $data[$column->key] = $value;
        }

        if ($data != ($record->data ?? [])) {
            $record->update(['data' => $data]);

            $record->versions()->create([
                'user_id' => $request->user()->id,
                'version_number' => $record->versions()->max('version_number') + 1,
                'data' => $data,
            ]);
        }

        return back();
    }

    public function destroy(Request $request, Workspace $workspace, Record $record): RedirectResponse
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            (int) $record->workspace_id === (int) $workspace->id,
            404
        );

        $record->delete();

        return back();
    }

    public function template(Request $request, Workspace $workspace): Response
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        $columns = $workspace->columns()
            ->where('is_system', false)
            ->orderBy('sort_order')
            ->get();

        $headers = $columns->pluck('label')->all();

        $csv = $this->openTempStream();

        fputcsv($csv, $headers);

        rewind($csv);
        $content = stream_get_contents($csv);
        fclose($csv);

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.
                str()->slug($workspace->name).'-template.csv"',
        ]);
    }

    public function checkDuplicates(Request $request, Workspace $workspace): JsonResponse
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        $data = $request->validate([
            'values' => ['required', 'array'],
            'values.*' => ['nullable', 'string', 'max:255'],
        ]);

        $identifier = $workspace->columns()
            ->where('is_unique', true)
            ->first();

        if (! $identifier) {
            return response()->json(['existing' => []]);
        }

        /** @var array{values: array<int, string|null>} $validatedValues */
        $validatedValues = $data['values'];

        $values = collect($validatedValues)
            ->filter(fn ($value) => filled($value))
            ->unique()
            ->values();

        $existing = $workspace->records()
            ->get()
            ->filter(function ($record) use ($identifier, $values) {
                $recordValue = trim((string) ($record->data[$identifier->key] ?? ''));

                return $values->contains($recordValue);
            })
            ->map(fn ($record) => $record->data[$identifier->key] ?? '')
            ->values();

        return response()->json([
            'existing' => $existing,
        ]);
    }

    public function export(Request $request, Workspace $workspace): Response
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        $columns = $workspace->columns()
            ->where('is_system', false)
            ->orderBy('sort_order')
            ->get();

        $records = $workspace->records()->get();

        $file = $this->openTempStream();

        fputcsv($file, $columns->pluck('label')->all());

        foreach ($records as $record) {
            $row = [];

            foreach ($columns as $column) {
                $row[] = $record->data[$column->key] ?? '';
            }

            fputcsv($file, $row);
        }

        rewind($file);
        $content = stream_get_contents($file);
        fclose($file);

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.
                str()->slug($workspace->name).'-export.csv"',
        ]);
    }

    public function import(Request $request, Workspace $workspace): RedirectResponse
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'mode' => ['required', 'in:skip,update'],
        ]);

        $columns = $workspace->columns()
            ->where('is_system', false)
            ->orderBy('sort_order')
            ->get();

        $uploadedFile = $request->file('file');
        $realPath = $uploadedFile->getRealPath();

        if ($realPath === false) {
            return back()->withErrors(['file' => 'Unable to read the uploaded CSV file.']);
        }

        $contents = file_get_contents($realPath);

        if ($contents === false) {
            return back()->withErrors(['file' => 'Unable to read the uploaded CSV file.']);
        }

        $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');

        $file = $this->openTempStream();
        fwrite($file, $contents);
        rewind($file);

        $headers = fgetcsv($file);

        if (isset($headers[0])) {
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
        }

        if (! $headers) {
            fclose($file);

            return back()->withErrors(['file' => 'The CSV file is empty.']);
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);

        if ($headers !== $columns->pluck('label')->all()) {
            fclose($file);

            return back()->withErrors([
                'file' => 'CSV headers do not match the current workspace template.',
            ]);
        }

        $identifier = $columns->firstWhere('is_unique', true);

        $existingRecords = [];

        if ($identifier) {
            foreach ($workspace->records()->get() as $record) {
                $data = $record->data ?? [];
                $value = trim((string) ($data[$identifier->key] ?? ''));

                if ($value !== '') {
                    $existingRecords[$value] = $record;
                }
            }
        }

        $seen = [];
        $newRecords = [];
        $updates = [];
        $updated = 0;
        $skipped = 0;
        $rowNumber = 1;

        while (($row = fgetcsv($file)) !== false) {
            $rowNumber++;
            $assignedIndex = $columns->search(
                fn ($column) => $column->key === 'assigned_to'
            );

            if ($assignedIndex !== false) {
                logger()->debug('CSV assigned_to diagnostic', [
                    'value' => $row[$assignedIndex] ?? null,
                    'hex' => isset($row[$assignedIndex])
                        ? bin2hex($row[$assignedIndex])
                        : null,
                ]);
            }
            if (count($row) === 1 && trim((string) $row[0]) === '') {
                continue;
            }

            if (count($row) !== $columns->count()) {
                fclose($file);

                return back()->withErrors([
                    'file' => "CSV row {$rowNumber} has an incorrect number of values.",
                ]);
            }

            $data = [];

            foreach ($columns as $index => $column) {
                $value = trim((string) ($row[$index] ?? ''));

                $hasBooleanDefault = $column->type === 'boolean'
                    && in_array($column->settings['default_value'] ?? '', ['true', 'false'], true);

                if ($column->is_required && $value === '' && ! $hasBooleanDefault) {
                    fclose($file);

                    return back()->withErrors([
                        'file' => "Row {$rowNumber}: {$column->label} is required.",
                    ]);
                }

                if ($value !== '') {
                    $valid = match ($column->type) {
                        'number' => is_numeric($value),
                        'date' => strtotime($value) !== false,
                        'boolean' => in_array(strtolower($value), [
                            'yes', 'no', '1', '0', 'true', 'false',
                        ], true),
                        default => true,
                    };

                    if (! $valid) {
                        fclose($file);

                        return back()->withErrors([
                            'file' => "Row {$rowNumber}: Invalid {$column->type} value in {$column->label}.",
                        ]);
                    }
                }

                $data[$column->key] = $value;
            }

            if ($identifier) {
                $value = trim((string) ($data[$identifier->key] ?? ''));

                if ($value !== '') {
                    if (isset($seen[$value])) {
                        $skipped++;

                        continue;
                    }

                    $seen[$value] = true;

                    if (isset($existingRecords[$value])) {
                        if ($request->input('mode') === 'skip') {
                            $skipped++;

                            continue;
                        }

                        $record = $existingRecords[$value];
                        $existingData = $record->data ?? [];

                        foreach ($data as $key => $newValue) {
                            if ($newValue !== '') {
                                $existingData[$key] = $newValue;
                            }
                        }

                        if ($existingData != ($record->data ?? [])) {
                            $updates[] = [
                                'id' => $record->id,
                                'data' => $existingData,
                            ];

                            $updated++;
                        }

                        continue;
                    }
                }
            }

            foreach ($columns as $column) {
                if ($column->type === 'boolean' && ($data[$column->key] ?? '') === '') {
                    $defaultValue = $column->settings['default_value'] ?? '';

                    if (in_array($defaultValue, ['true', 'false'], true)) {
                        $data[$column->key] = $defaultValue;
                    }
                }
            }

            $newRecords[] = [
                'data' => $data,
            ];

        }

        fclose($file);

        // Save everything only after the entire CSV is validated.
        DB::transaction(function () use ($workspace, $request, $newRecords, $updates) {
            foreach ($updates as $update) {
                $record = $workspace->records()->findOrFail($update['id']);

                $record->update([
                    'data' => $update['data'],
                ]);

                $record->versions()->create([
                    'user_id' => $request->user()->id,
                    'version_number' => $record->versions()->max('version_number') + 1,
                    'data' => $update['data'],
                ]);
            }

            foreach ($newRecords as $newRecord) {
                $record = $workspace->records()->create([
                    'data' => $newRecord['data'],
                ]);

                $record->versions()->create([
                    'user_id' => $request->user()->id,
                    'version_number' => 1,
                    'data' => $record->data,
                ]);
            }
        });

        return back()->with(
            'success',
            count($newRecords)." imported, {$updated} updated, {$skipped} skipped."
        );
    }

    public function history(
        Request $request,
        Workspace $workspace,
        Record $record
    ): JsonResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            (int) $record->workspace_id === (int) $workspace->id,
            404
        );

        return response()->json(
            $record->versions()
                ->with('user:id,name')
                ->get()
                ->map(fn ($version) => [
                    'id' => $version->id,
                    'version_number' => $version->version_number,
                    'data' => $version->data,
                    'user' => $version->user->name ?? 'Deleted user',
                    'created_at' => $version->created_at,
                ])
        );
    }

    public function qr(
        Request $request,
        Workspace $workspace,
        Record $record,
        QrCodeService $qrCodeService
    ): Response {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless($workspace->qr_enabled, 404);

        abort_unless(
            (int) $record->workspace_id === (int) $workspace->id,
            404
        );

        return response(
            $qrCodeService->generate($record->qr_token),
            200,
            ['Content-Type' => 'image/svg+xml']
        );
    }

    public function scanQr(
        Request $request,
        Workspace $workspace,
        Record $record
    ): JsonResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless($workspace->qr_enabled, 404);

        abort_unless(
            (int) $record->workspace_id === (int) $workspace->id,
            404
        );

        $validated = $request->validate([
            'token' => ['required', 'uuid'],
        ]);

        // Verify the scanned QR token.
        if (! hash_equals(
            (string) $record->qr_token,
            $validated['token']
        )) {
            return response()->json([
                'verified' => false,
                'message' => 'QR code does not match this record.',
            ]);
        }

        // Execute all configured success actions atomically.
        $actions = $workspace->qr_settings['success_actions'] ?? [];

        DB::transaction(function () use (
            $workspace,
            $record,
            $actions
        ) {
            $engine = app(ActionEngine::class);

            foreach ($actions as $action) {
                $engine->execute($workspace, $record, $action);
            }
        });

        return response()->json([
            'verified' => true,
            'message' => 'Verification successful.',
        ]);
    }

    /**
     * @return resource
     */
    private function openTempStream()
    {
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new \RuntimeException('Unable to open temporary CSV stream.');
        }

        return $stream;
    }
}
