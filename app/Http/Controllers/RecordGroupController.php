<?php

namespace App\Http\Controllers;

use App\Models\RecordGroup;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordGroupController extends Controller
{
    public function store(
        Request $request,
        Workspace $workspace
    ): RedirectResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        $validated = $request->validate([
            'record_ids' => ['required', 'array', 'min:2'],
            'record_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $records = $workspace->records()
            ->whereIn('id', $validated['record_ids'])
            ->get();

        if ($records->count() !== count($validated['record_ids'])) {
            throw ValidationException::withMessages([
                'record_ids' => 'Some selected records are invalid.',
            ]);
        }

        if ($records->contains(fn ($record) => $record->group_id !== null)) {
            throw ValidationException::withMessages([
                'record_ids' => 'Unmerge existing groups before merging these records.',
            ]);
        }

        DB::transaction(function () use ($workspace, $records) {
            $group = RecordGroup::create([
                'workspace_id' => $workspace->id,
            ]);

            foreach ($records as $record) {
                $record->group_id = $group->id;
                $record->save();
            }
        });

        return back()->with('success', 'Records grouped successfully.');
    }

    public function destroy(
        Request $request,
        Workspace $workspace,
        RecordGroup $group
    ): RedirectResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            (int) $group->workspace_id === (int) $workspace->id,
            404
        );

        DB::transaction(function () use ($group) {
            $group->records()->update(['group_id' => null]);
            $group->delete();
        });

        return back()->with('success', 'Group removed successfully.');
    }
}
