<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Models\WorkspaceDashboardWidget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkspaceDashboardWidgetController extends Controller
{
    public function store(Request $request, Workspace $workspace): RedirectResponse
    {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],

            'value_column' => [
                'required',
                'string',
                Rule::exists('workspace_columns', 'key')
                    ->where('workspace_id', $workspace->id)
                    ->where('is_system', false),
            ],

            'widget_type' => [
                'required',
                Rule::in(['number', 'pie', 'bar', 'line']),
            ],

            'calculation' => [
                'required_if:widget_type,number',
                'nullable',
                Rule::in(['count', 'sum', 'average', 'min', 'max']),
            ],

            'date_grouping' => [
                'required',
                Rule::in(['day', 'month', 'year']),
            ],
        ]);

        $valueColumn = $workspace->columns()
            ->where('key', $validated['value_column'])
            ->first();

        if (
            $validated['widget_type'] === 'number'
            && in_array(
                $validated['calculation'] ?? 'count',
                ['sum', 'average', 'min', 'max'],
                true
            )
            && $valueColumn->type !== 'number'
        ) {
            throw ValidationException::withMessages([
                'calculation' => 'This calculation requires a Number column.',
            ]);
        }

        $workspace->dashboardWidgets()->create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'column_key' => $validated['value_column'],
            'widget_type' => $validated['widget_type'],
            'date_grouping' => $validated['date_grouping'],
            'sort_order' => $workspace->dashboardWidgets()->count(),
            'calculation' => $validated['calculation'] ?? 'count',
        ]);

        return back()->with('success', 'Widget added successfully.');
    }

    public function update(
        Request $request,
        Workspace $workspace,
        WorkspaceDashboardWidget $widget
    ): RedirectResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            (int) $widget->workspace_id === (int) $workspace->id,
            404
        );

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'value_column' => [
                'required',
                'string',
                Rule::exists('workspace_columns', 'key')
                    ->where('workspace_id', $workspace->id)
                    ->where('is_system', false),
            ],
            'widget_type' => [
                'required',
                Rule::in(['number', 'pie', 'bar', 'line']),
            ],

            'date_grouping' => [
                'required',
                Rule::in(['day', 'month', 'year']),
            ],
            'calculation' => [
                'required_if:widget_type,number',
                'nullable',
                Rule::in(['count', 'sum', 'average', 'min', 'max']),
            ],
        ]);

        $valueColumn = $workspace->columns()
            ->where('key', $validated['value_column'])
            ->first();

        if (
            $validated['widget_type'] === 'number'
            && in_array(
                $validated['calculation'] ?? 'count',
                ['sum', 'average', 'min', 'max'],
                true
            )
            && $valueColumn->type !== 'number'
        ) {
            throw ValidationException::withMessages([
                'calculation' => 'This calculation requires a Number column.',
            ]);
        }

        $widget->update([
            'title' => $validated['title'],
            'column_key' => $validated['value_column'],
            'widget_type' => $validated['widget_type'],
            'calculation' => $validated['calculation'] ?? 'count',
            'date_grouping' => $validated['date_grouping'],
        ]);

        return back()->with('success', 'Widget updated successfully.');

    }

    public function destroy(
        Request $request,
        Workspace $workspace,
        WorkspaceDashboardWidget $widget
    ): RedirectResponse {
        abort_unless(
            (int) $workspace->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            (int) $widget->workspace_id === (int) $workspace->id,
            404
        );

        $widget->delete();

        return back()->with('success', 'Widget deleted successfully.');
    }
}
