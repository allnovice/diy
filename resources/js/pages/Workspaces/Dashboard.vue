<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Settings } from '@lucide/vue';
import { computed, ref } from 'vue';
import DashboardWidgetChart from '@/components/DashboardWidgetChart.vue';

const showConfig = ref(false);
const showWidgetForm = ref(false);
const editingWidgetId = ref<number | null>(null);
interface WidgetForm {
    title: string;
    widget_type: string;
    value_column: string;
    calculation: string;
    date_grouping: string;
}

const widgetForm = ref<WidgetForm>({
    title: '',
    widget_type: 'number',
    value_column: '',
    calculation: 'count',
    date_grouping: 'month',
});

const visualizationOptions = [
    { value: 'number', label: 'Number Card' },
    { value: 'pie', label: 'Pie Chart' },
    { value: 'bar', label: 'Bar Chart' },
    { value: 'line', label: 'Line Chart' },
];
function saveWidget() {
    const url = editingWidgetId.value
        ? `/workspace/${props.workspace.id}/dashboard/widgets/${editingWidgetId.value}`
        : `/workspace/${props.workspace.id}/dashboard/widgets`;

    const options = {
        onSuccess: () => {
            showWidgetForm.value = false;
            editingWidgetId.value = null;

            widgetForm.value = {
                title: '',
                widget_type: 'number',
                value_column: '',
                calculation: 'count',
                date_grouping: 'month',
            };
        },
    };

    if (editingWidgetId.value) {
        router.put(url, widgetForm.value, options);
    } else {
        router.post(url, widgetForm.value, options);
    }
}
function editWidget(widget: DashboardWidget) {
    editingWidgetId.value = widget.id;

    widgetForm.value = {
        title: widget.title,
        widget_type: widget.widget_type,
        value_column: widget.column_key,
        calculation: widget.calculation ?? 'count',
        date_grouping: widget.date_grouping,
    };

    showConfig.value = true;
    showWidgetForm.value = true;
}

function deleteWidget(widget: DashboardWidget) {
    if (!confirm(`Delete "${widget.title}"?`)) {
        return;
    }

    router.delete(
        `/workspace/${props.workspace.id}/dashboard/widgets/${widget.id}`,
    );
}
function formatWidgetValue(widget: DashboardWidget) {
    const column = props.workspace.columns.find(
        (column) => column.key === widget.column_key,
    );

    const value = widget.data.value;

    if (value === undefined || value === null) {
        return 'N/A';
    }

    const settings = column?.settings;

    if (settings?.format === 'currency') {
        return new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: settings.currency ?? 'PHP',
            minimumFractionDigits: settings.decimals ?? 2,
            maximumFractionDigits: settings.decimals ?? 2,
            useGrouping: settings.thousands_separator ?? true,
        }).format(value);
    }

    return new Intl.NumberFormat('en-PH', {
        minimumFractionDigits: settings?.decimals ?? 0,
        maximumFractionDigits: settings?.decimals ?? 0,
        useGrouping: settings?.thousands_separator ?? true,
    }).format(value);
}
interface WorkspaceColumn {
    id: number;
    label: string;
    key: string;
    type: string;
    is_system: boolean;
    settings: {
        format?: 'number' | 'currency';
        currency?: string;
        decimals?: number;
        thousands_separator?: boolean;
    } | null;
}
interface DashboardWidget {
    id: number;
    title: string;
    column_key: string;
    widget_type: string;
    calculation: string;
    settings: Record<string, unknown> | null;
    sort_order: number;
    date_grouping: string;
    data: {
        value?: number | null;
        data?: Array<{
            label: string;
            value: number;
            percentage?: number;
        }>;
        total?: number;
    };
}

interface Workspace {
    id: number;
    name: string;
    description: string | null;
    columns: WorkspaceColumn[];
    dashboard_widgets: DashboardWidget[];
}
interface DashboardStats {
    total_records: number;
    recent_records: number;
}

const props = defineProps<{
    workspace: Workspace;
    stats: DashboardStats;
}>();
</script>

<template>
    <Head :title="`${workspace.name} Dashboard`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex items-start justify-between">
            <div>
                <h1 class="text-2xl font-semibold">
                    {{ workspace.name }} Dashboard
                </h1>
                <p class="text-sm text-muted-foreground">
                    Workspace overview and insights.
                </p>
            </div>

            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-md border px-3 py-2 text-sm hover:bg-accent"
                @click="showConfig = true"
            >
                <Settings class="size-4" />
                Configure
            </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border p-5">
                <p class="text-sm text-muted-foreground">Total Records</p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ stats.total_records }}
                </p>
            </div>

            <div class="rounded-xl border p-5">
                <p class="text-sm text-muted-foreground">
                    Records Added (7 Days)
                </p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ stats.recent_records }}
                </p>
            </div>
        </div>

        <!-- Configured Dashboard Widgets -->
        <div
            v-for="widget in workspace.dashboard_widgets"
            :key="widget.id"
            class="rounded-xl border p-5"
        >
            <p class="text-sm font-medium">
                {{ widget.title }}
            </p>

            <p class="mt-2 text-xs text-muted-foreground">
                {{ widget.column_key }} · {{ widget.widget_type }}
            </p>

            <div class="flex gap-2">
                <button
                    type="button"
                    class="text-sm text-primary hover:underline"
                    @click="editWidget(widget)"
                >
                    Edit
                </button>

                <button
                    type="button"
                    class="text-sm text-destructive hover:underline"
                    @click="deleteWidget(widget)"
                >
                    Delete
                </button>
            </div>

            <div
                v-if="widget.widget_type === 'number' && widget.data.data"
                class="mt-4 grid grid-cols-3 gap-3"
            >
                <div v-for="item in widget.data.data" :key="item.label">
                    <p class="text-sm text-muted-foreground">
                        {{ item.label }}
                    </p>

                    <p class="text-2xl font-semibold">
                        {{ item.value }}
                    </p>

                    <p class="text-xs text-muted-foreground">
                        {{ item.percentage }}%
                    </p>
                </div>
            </div>

            <p
                v-else-if="widget.data.value !== undefined"
                class="mt-4 text-3xl font-semibold"
            >
                {{ formatWidgetValue(widget) }}
            </p>

            <DashboardWidgetChart
                v-else-if="
                    ['pie', 'bar', 'line'].includes(widget.widget_type) &&
                    widget.data.data
                "
                :chart-type="widget.widget_type as 'pie' | 'bar' | 'line'"
                :data="widget.data.data"
            />
        </div>
    </div>

    <!-- Dashboard Configuration Dialog -->
    <div
        v-if="showConfig"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @click.self="showConfig = false"
    >
        <div
            class="w-full max-w-lg rounded-xl border bg-background p-6 shadow-xl"
        >
            <div class="mb-5 flex items-center justify-between">
                <h2 class="text-lg font-semibold">Configure Dashboard</h2>

                <button
                    type="button"
                    class="text-muted-foreground hover:text-foreground"
                    @click="showConfig = false"
                >
                    ✕
                </button>
            </div>

            <p class="text-sm text-muted-foreground">
                Customize the widgets displayed on this workspace dashboard.
            </p>

            <div class="mt-6 space-y-3">
                <div
                    v-if="workspace.dashboard_widgets.length === 0"
                    class="rounded-lg border border-dashed p-8 text-center"
                >
                    <p class="text-sm text-muted-foreground">
                        No widgets configured yet.
                    </p>
                </div>

                <div
                    v-for="widget in workspace.dashboard_widgets"
                    :key="widget.id"
                    class="flex items-center justify-between rounded-lg border p-3"
                >
                    <div>
                        <p class="font-medium">{{ widget.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ widget.column_key }} {{ widget.widget_type }}
                        </p>
                    </div>

                    <div class="flex gap-3">
                        <button
                            type="button"
                            class="text-sm text-primary hover:underline"
                            @click="editWidget(widget)"
                        >
                            Edit
                        </button>

                        <button
                            type="button"
                            class="text-sm text-destructive hover:underline"
                            @click="deleteWidget(widget)"
                        >
                            Delete
                        </button>
                    </div>
                </div>

                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground hover:bg-primary/90"
                    @click="showWidgetForm = true"
                >
                    + Add Widget
                </button>
            </div>

            <div
                v-if="showWidgetForm"
                class="mt-5 space-y-4 rounded-lg border p-4"
            >
                <h3 class="font-medium">New Widget</h3>

                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Widget Title
                    </label>
                    <input
                        v-model="widgetForm.title"
                        type="text"
                        placeholder="e.g. Property Status"
                        class="w-full rounded-md border bg-background p-2 text-sm"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Value Column
                    </label>

                    <select
                        v-model="widgetForm.value_column"
                        class="w-full rounded-md border bg-background p-2 text-sm"
                    >
                        <option value="" disabled>Select a column</option>
                        <option
                            v-for="column in workspace.columns.filter(
                                (c) => !c.is_system,
                            )"
                            :key="column.id"
                            :value="column.key"
                        >
                            {{ column.label }} ({{ column.type }})
                        </option>
                    </select>
                </div>

                <div v-if="widgetForm.widget_type === 'line'">
                    <label class="mb-2 block text-sm font-medium">
                        Date Grouping
                    </label>

                    <select
                        v-model="widgetForm.date_grouping"
                        class="w-full rounded-md border bg-background p-2 text-sm"
                    >
                        <option value="day">Daily</option>
                        <option value="month">Monthly</option>
                        <option value="year">Yearly</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Visualization
                    </label>

                    <select
                        v-model="widgetForm.widget_type"
                        class="w-full rounded-md border bg-background p-2 text-sm"
                    >
                        <option
                            v-for="option in visualizationOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <div
                    v-if="
                        widgetForm.widget_type === 'number' &&
                        workspace.columns.find(
                            (c) => c.key === widgetForm.value_column,
                        )?.type === 'number'
                    "
                >
                    <label class="mb-2 block text-sm font-medium">
                        Calculation
                    </label>

                    <select
                        v-model="widgetForm.calculation"
                        class="w-full rounded-md border bg-background p-2 text-sm"
                    >
                        <option value="count">Count</option>
                        <option value="sum">Sum</option>
                        <option value="average">Average</option>
                        <option value="min">Minimum</option>
                        <option value="max">Maximum</option>
                    </select>
                </div>

                <button
                    type="button"
                    class="text-sm text-muted-foreground hover:text-foreground"
                    @click="showWidgetForm = false"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground hover:bg-primary/90"
                    :disabled="
                        !widgetForm.title.trim() ||
                        !widgetForm.value_column ||
                        !widgetForm.widget_type
                    "
                    @click="saveWidget"
                >
                    Save Widget
                </button>
            </div>

            <div class="mt-6 flex justify-end">
                <button
                    type="button"
                    class="rounded-md border px-4 py-2 text-sm hover:bg-accent"
                    @click="showConfig = false"
                >
                    Close
                </button>
            </div>
        </div>
    </div>
</template>
