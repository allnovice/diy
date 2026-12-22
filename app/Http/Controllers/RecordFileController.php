<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Models\RecordFile;
use App\Models\Workspace;
use App\Models\WorkspaceColumn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecordFileController extends Controller
{
    public function store(
        Request $request,
        Workspace $workspace,
        Record $record,
        WorkspaceColumn $column
    ): RedirectResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            (int) $record->workspace_id === (int) $workspace->id &&
            (int) $column->workspace_id === (int) $workspace->id &&
            $column->type === 'file',
            404
        );

        $acceptedTypes = $column->settings['accepted_types'] ?? [
            'pdf', 'jpg', 'jpeg', 'png',
        ];

        $maxSize = (int) ($column->settings['max_size'] ?? 10);

        $data = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => [
                'required',
                File::types($acceptedTypes)->max($maxSize * 1024),
            ],
        ]);

        foreach ($data['files'] as $file) {
            $path = $file->store(
                "workspaces/{$workspace->id}/records/{$record->id}",
                'local'
            );

            RecordFile::create([
                'record_id' => $record->id,
                'workspace_column_id' => $column->id,
                'original_name' => $file->getClientOriginalName(),
                'stored_name' => basename($path),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'path' => $path,
            ]);
        }

        return back()->with('success', 'Files uploaded successfully.');
    }

    public function download(
        Request $request,
        Workspace $workspace,
        Record $record,
        RecordFile $recordFile
    ): StreamedResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            (int) $record->workspace_id === (int) $workspace->id &&
            (int) $recordFile->record_id === (int) $record->id,
            404
        );

        abort_unless(Storage::disk('local')->exists($recordFile->path), 404);

        return Storage::disk('local')->download(
            $recordFile->path,
            $recordFile->original_name
        );
    }

    public function preview(
        Request $request,
        Workspace $workspace,
        Record $record,
        RecordFile $recordFile
    ): StreamedResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            (int) $record->workspace_id === (int) $workspace->id &&
            (int) $recordFile->record_id === (int) $record->id,
            404
        );

        abort_unless(
            in_array($recordFile->mime_type, [
                'application/pdf',
                'image/jpeg',
                'image/png',
            ], true),
            404
        );

        abort_unless(
            Storage::disk('local')->exists($recordFile->path),
            404
        );

        return Storage::disk('local')->response(
            $recordFile->path,
            $recordFile->original_name,
            [
                'Content-Type' => $recordFile->mime_type,
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function destroy(
        Request $request,
        Workspace $workspace,
        Record $record,
        RecordFile $recordFile
    ): RedirectResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            (int) $record->workspace_id === (int) $workspace->id &&
            (int) $recordFile->record_id === (int) $record->id,
            404
        );

        DB::transaction(function () use ($recordFile) {
            Storage::disk('local')->delete($recordFile->path);
            $recordFile->delete();
        });

        return back()->with('success', 'File removed successfully.');
    }
}
