<?php

namespace App\Http\Controllers;

use App\Models\OrganizationDashboardWidget;
use App\Services\SqlReportingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrganizationDashboardWidgetController extends Controller
{
    public function index(Request $request, SqlReportingService $reporting): JsonResponse
    {
        $widgets = OrganizationDashboardWidget::where(
            'user_id',
            $request->user()->id
        )
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $widgets = $widgets->map(function ($widget) use ($reporting, $request) {
            try {
                $result = $reporting->execute(
                    (int) $request->user()->id,
                    $widget->query
                );

                return [
                    ...$widget->toArray(),
                    'result' => $result,
                    'error' => null,
                ];
            } catch (\Throwable $e) {
                return [
                    ...$widget->toArray(),
                    'result' => null,
                    'error' => 'Unable to execute this widget query.',
                ];
            }
        });

        return response()->json($widgets);
    }

    public function store(Request $request, SqlReportingService $reporting): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'query' => ['required', 'string', 'max:5000'],
            'widget_type' => [
                'required',
                Rule::in(['number', 'table', 'bar', 'line', 'pie']),
            ],
            'settings' => ['nullable', 'array'],
        ]);

        // Validate by executing before saving.
        $reporting->execute(
            (int) $request->user()->id,
            $validated['query']
        );

        $widget = OrganizationDashboardWidget::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'sort_order' => OrganizationDashboardWidget::where(
                'user_id',
                $request->user()->id
            )->max('sort_order') + 1,
        ]);

        return response()->json($widget, 201);
    }

    public function update(
        Request $request,
        OrganizationDashboardWidget $widget,
        SqlReportingService $reporting
    ): JsonResponse {
        abort_unless(
            $widget->user_id === $request->user()->id,
            403
        );

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'query' => ['sometimes', 'required', 'string', 'max:5000'],
            'widget_type' => [
                'sometimes',
                'required',
                Rule::in(['number', 'table', 'bar', 'line', 'pie']),
            ],
            'settings' => ['nullable', 'array'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        if (isset($validated['query'])) {
            $reporting->execute(
                (int) $request->user()->id,
                $validated['query']
            );
        }

        $widget->update($validated);

        return response()->json($widget);
    }

    public function destroy(
        Request $request,
        OrganizationDashboardWidget $widget
    ): JsonResponse {
        abort_unless(
            $widget->user_id === $request->user()->id,
            403
        );

        $widget->delete();

        return response()->json([
            'message' => 'Widget deleted.',
        ]);
    }
}
