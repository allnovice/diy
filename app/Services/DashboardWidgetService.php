<?php

namespace App\Services;

use App\Models\Workspace;
use App\Models\WorkspaceDashboardWidget;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class DashboardWidgetService
{
    /**
     * @return array<string, mixed>
     */
    public function calculate(
        Workspace $workspace,
        WorkspaceDashboardWidget $widget
    ): array {
        $columns = $workspace->columns()
            ->where('is_system', false)
            ->get()
            ->keyBy('key');

        $valueColumn = $columns->get($widget->column_key);

        if (! $valueColumn) {
            throw ValidationException::withMessages([
                'widget' => 'Invalid value column.',
            ]);
        }

        $records = $workspace->records()->get();

        if ($valueColumn->type === 'boolean') {

            $rawValues = $records->map(
                fn ($record) => data_get(
                    $record->data,
                    $valueColumn->key
                )
            );

            $total = $rawValues->count();

            $categories = [
                'True' => 0,
                'False' => 0,
                'N/A' => 0,
            ];

            foreach ($rawValues as $value) {
                if (in_array($value, [true, 1, '1', 'true'], true)) {
                    $categories['True']++;
                } elseif (in_array($value, [false, 0, '0', 'false'], true)) {
                    $categories['False']++;
                } else {
                    $categories['N/A']++;
                }
            }

            $data = collect($categories)->map(
                fn ($count, $label) => [
                    'label' => $label,
                    'value' => $count,
                    'percentage' => $total > 0
                        ? round(($count / $total) * 100, 1)
                        : 0,
                ]
            )->values()->all();

            return [
                'data' => $data,
                'total' => $total,
            ];
        }

        // Number cards calculate a single aggregated value.
        if ($widget->widget_type === 'number') {
            $values = $records
                ->map(fn ($record) => data_get(
                    $record->data,
                    $valueColumn->key
                ))
                ->filter(fn ($value) => $value !== null && $value !== '')
                ->filter(fn ($value) => is_numeric($value))
                ->map(fn ($value) => (float) $value);

            $calculation = $widget->calculation ?? 'count';

            $result = match ($calculation) {
                'sum' => $values->sum(),
                'average' => $values->avg() ?? 0,
                'min' => $values->min() ?? 0,
                'max' => $values->max() ?? 0,
                default => $records->count(),
            };

            return [
                'value' => $result,
            ];
        }

        // Charts automatically group records using the selected column.
        $groups = $records->groupBy(function ($record) use (
            $valueColumn,
            $widget
        ) {
            $value = data_get($record->data, $valueColumn->key);

            if ($value === null || $value === '') {
                return 'N/A';
            }

            if ($valueColumn->type === 'boolean') {
                return in_array($value, [true, 1, '1', 'true'], true)
                    ? 'True'
                    : 'False';
            }

            if ($valueColumn->type === 'date') {
                try {
                    $date = Carbon::parse($value);

                    return match ($widget->date_grouping) {
                        'day' => $date->format('Y-m-d'),
                        'year' => $date->format('Y'),
                        default => $date->format('Y-m'),
                    };
                } catch (\Throwable) {
                    return 'Invalid Date';
                }
            }

            return (string) $value;
        });

        $data = $groups->map(function ($items, $label) {
            return [
                'label' => (string) $label,
                'value' => $items->count(),
            ];
        })->values();

        return [
            'data' => $data->all(),
        ];

    }
}
