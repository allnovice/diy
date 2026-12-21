<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { dashboard } from '@/routes';
import DashboardWidgetChart from '@/components/DashboardWidgetChart.vue';

interface DashboardStats {
    total_workspaces: number;
    total_records: number;
    qr_enabled: number;
    recent_records: number;
}

type WidgetType = 'number' | 'table' | 'bar' | 'line' | 'pie';

interface QueryResult {
    columns: string[];
    rows: Record<string, unknown>[];
    row_count: number;
}

interface DashboardWidget {
    id: number;
    title: string;
    query: string;
    widget_type: WidgetType;
    result: QueryResult | null;
    error: string | null;
}

const props = defineProps<{
    stats: DashboardStats;
}>();

const widgets = ref<DashboardWidget[]>([]);
const showForm = ref(false);
const isEditing = ref(false);
const editingWidgetId = ref<number | null>(null);
const isLoading = ref(false);
const isSaving = ref(false);
const pageError = ref('');
const formError = ref('');

const newWidget = ref({
    title: '',
    query: '',
    widget_type: 'table' as WidgetType,
});

const editWidget = ref({
    title: '',
    query: '',
    widget_type: 'table' as WidgetType,
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

async function loadWidgets() {
    isLoading.value = true;
    pageError.value = '';

    try {
        const response = await fetch('/organization-dashboard/widgets', {
            headers: {
                Accept: 'application/json',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error('Unable to load dashboard widgets.');
        }

        widgets.value = await response.json();
    } catch (error) {
        pageError.value =
            error instanceof Error
                ? error.message
                : 'Unable to load dashboard widgets.';
    } finally {
        isLoading.value = false;
    }
}

async function createWidget() {
    isSaving.value = true;
    formError.value = '';

    try {
        const csrfToken = document.querySelector<HTMLMetaElement>(
            'meta[name="csrf-token"]',
        )?.content;

        const response = await fetch('/organization-dashboard/widgets', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            },
            credentials: 'same-origin',
            body: JSON.stringify(newWidget.value),
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'Unable to save the widget.');
        }

        newWidget.value = {
            title: '',
            query: '',
            widget_type: 'table',
        };

        showForm.value = false;
        await loadWidgets();
    } catch (error) {
        formError.value =
            error instanceof Error
                ? error.message
                : 'Unable to save the widget.';
    } finally {
        isSaving.value = false;
    }
}

function startEditing(widget: DashboardWidget) {
    editingWidgetId.value = widget.id;

    editWidget.value = {
        title: widget.title,
        query: widget.query,
        widget_type: widget.widget_type,
    };

    formError.value = '';
    isEditing.value = true;
}

function cancelEditing() {
    isEditing.value = false;
    editingWidgetId.value = null;
    formError.value = '';
}

async function updateWidget() {
    if (editingWidgetId.value === null) {
        return;
    }

    isSaving.value = true;
    formError.value = '';

    try {
        const csrfToken = document.querySelector<HTMLMetaElement>(
            'meta[name="csrf-token"]',
        )?.content;

        const response = await fetch(
            `/organization-dashboard/widgets/${editingWidgetId.value}`,
            {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                },
                credentials: 'same-origin',
                body: JSON.stringify(editWidget.value),
            },
        );

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'Unable to update the widget.');
        }

        cancelEditing();
        await loadWidgets();
    } catch (error) {
        formError.value =
            error instanceof Error
                ? error.message
                : 'Unable to update the widget.';
    } finally {
        isSaving.value = false;
    }
}

async function deleteWidget(id: number) {
    if (!window.confirm('Delete this dashboard widget?')) {
        return;
    }

    try {
        const csrfToken = document.querySelector<HTMLMetaElement>(
            'meta[name="csrf-token"]',
        )?.content;

        const response = await fetch(`/organization-dashboard/widgets/${id}`, {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error('Unable to delete the widget.');
        }

        await loadWidgets();
    } catch (error) {
        pageError.value =
            error instanceof Error
                ? error.message
                : 'Unable to delete the widget.';
    }
}

function chartRows(widget: DashboardWidget) {
    if (!widget.result || widget.result.columns.length < 2) {
        return [];
    }

    const labelColumn = widget.result.columns[0];
    const valueColumn = widget.result.columns[1];

    return widget.result.rows.map((row) => ({
        label: String(row[labelColumn] ?? ''),
        value: Number(row[valueColumn] ?? 0),
    }));
}

function kpiValue(widget: DashboardWidget): string {
    if (
        !widget.result ||
        !widget.result.columns.length ||
        !widget.result.rows.length
    ) {
        return 'No data';
    }

    const column = widget.result.columns[0];
    return formatCell(widget.result.rows[0][column]);
}

function formatCell(value: unknown): string {
    if (value === null || value === undefined) {
        return '';
    }

    if (typeof value === 'object') {
        return JSON.stringify(value);
    }

    return String(value);
}

onMounted(loadWidgets);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div>
            <h1 class="text-2xl font-semibold">Dashboard</h1>
            <p class="text-sm text-muted-foreground">
                Overview of your workspaces and records.
            </p>
        </div>

        <!-- Existing summary cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border p-5">
                <p class="text-sm text-muted-foreground">Workspaces</p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ props.stats.total_workspaces }}
                </p>
            </div>

            <div class="rounded-xl border p-5">
                <p class="text-sm text-muted-foreground">Total Records</p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ props.stats.total_records }}
                </p>
            </div>

            <div class="rounded-xl border p-5">
                <p class="text-sm text-muted-foreground">QR Enabled</p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ props.stats.qr_enabled }}
                </p>
            </div>

            <div class="rounded-xl border p-5">
                <p class="text-sm text-muted-foreground">
                    Records Added (7 Days)
                </p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ props.stats.recent_records }}
                </p>
            </div>
        </div>

        <!-- SQL Widgets heading and actions -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold">Custom Widgets</h2>
                <p class="text-sm text-muted-foreground">
                    Build dashboard widgets using SQL queries.
                </p>
            </div>

            <div class="flex gap-2">
                <button
                    type="button"
                    class="rounded-lg border px-4 py-2 text-sm hover:bg-muted"
                    @click="loadWidgets"
                    :disabled="isLoading"
                >
                    {{ isLoading ? 'Refreshing...' : 'Refresh' }}
                </button>

                <button
                    type="button"
                    class="rounded-lg bg-primary px-4 py-2 text-sm text-primary-foreground hover:opacity-90"
                    @click="showForm = !showForm"
                >
                    {{ showForm ? 'Cancel' : '+ Add Widget' }}
                </button>
            </div>
        </div>

        <!-- Add Widget form -->
        <div v-if="showForm" class="rounded-xl border p-5">
            <h3 class="mb-4 font-semibold">Create SQL Widget</h3>

            <form class="flex flex-col gap-4" @submit.prevent="createWidget">
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Widget Title
                    </label>
                    <input
                        v-model="newWidget.title"
                        type="text"
                        required
                        maxlength="255"
                        placeholder="e.g. Records by Workspace"
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Visualization
                    </label>
                    <select
                        v-model="newWidget.widget_type"
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    >
                        <option value="number">Number / KPI</option>
                        <option value="table">Table</option>
                        <option value="bar">Bar Chart</option>
                        <option value="line">Line Chart</option>
                        <option value="pie">Pie Chart</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        SQL Query
                    </label>
                    <textarea
                        v-model="newWidget.query"
                        required
                        rows="7"
                        maxlength="5000"
                        placeholder="SELECT ..."
                        class="w-full rounded-lg border bg-background px-3 py-2 font-mono text-sm"
                    />
                    <p class="mt-1 text-xs text-muted-foreground">
                        Use SELECT queries against your available reporting
                        tables. Charts use the first column as labels and the
                        second as values.
                    </p>
                </div>

                <p v-if="formError" class="text-sm text-destructive">
                    {{ formError }}
                </p>

                <div>
                    <button
                        type="submit"
                        :disabled="isSaving"
                        class="rounded-lg bg-primary px-4 py-2 text-sm text-primary-foreground disabled:opacity-50"
                    >
                        {{ isSaving ? 'Saving...' : 'Save Widget' }}
                    </button>
                </div>
            </form>
        </div>

        <p v-if="pageError" class="text-sm text-destructive">
            {{ pageError }}
        </p>

        <p
            v-if="isLoading && widgets.length === 0"
            class="text-sm text-muted-foreground"
        >
            Loading widgets...
        </p>

        <div
            v-else-if="widgets.length === 0"
            class="rounded-xl border border-dashed p-8 text-center"
        >
            <p class="font-medium">No custom widgets yet</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Add a widget to display your SQL query results here.
            </p>
        </div>

        <!-- Saved widgets -->
        <div v-else class="grid gap-4 lg:grid-cols-2">
            <div
                v-for="widget in widgets"
                :key="widget.id"
                class="min-w-0 rounded-xl border p-5"
            >
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h3 class="font-semibold">{{ widget.title }}</h3>

                    <div class="flex gap-3">
                        <button
                            type="button"
                            class="text-sm text-primary hover:underline"
                            @click="startEditing(widget)"
                        >
                            Edit
                        </button>

                        <button
                            type="button"
                            class="text-sm text-destructive hover:underline"
                            @click="deleteWidget(widget.id)"
                        >
                            Delete
                        </button>
                    </div>
                </div>

                <!-- Edit Widget Form -->
                <div
                    v-if="isEditing && editingWidgetId === widget.id"
                    class="flex flex-col gap-4"
                >
                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Widget Title
                        </label>
                        <input
                            v-model="editWidget.title"
                            type="text"
                            required
                            maxlength="255"
                            class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Visualization
                        </label>
                        <select
                            v-model="editWidget.widget_type"
                            class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                        >
                            <option value="number">Number / KPI</option>
                            <option value="table">Table</option>
                            <option value="bar">Bar Chart</option>
                            <option value="line">Line Chart</option>
                            <option value="pie">Pie Chart</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            SQL Query
                        </label>
                        <textarea
                            v-model="editWidget.query"
                            required
                            rows="7"
                            maxlength="5000"
                            class="w-full rounded-lg border bg-background px-3 py-2 font-mono text-sm"
                        />
                    </div>

                    <p v-if="formError" class="text-sm text-destructive">
                        {{ formError }}
                    </p>

                    <div class="flex gap-2">
                        <button
                            type="button"
                            :disabled="isSaving"
                            class="rounded-lg bg-primary px-4 py-2 text-sm text-primary-foreground disabled:opacity-50"
                            @click="updateWidget"
                        >
                            {{ isSaving ? 'Saving...' : 'Save Changes' }}
                        </button>

                        <button
                            type="button"
                            :disabled="isSaving"
                            class="rounded-lg border px-4 py-2 text-sm hover:bg-muted"
                            @click="cancelEditing"
                        >
                            Cancel
                        </button>
                    </div>
                </div>

                <p v-if="widget.error" class="text-sm text-destructive">
                    {{ widget.error }}
                </p>

                <template v-else-if="widget.result">
                    <!-- Number / KPI -->
                    <div v-if="widget.widget_type === 'number'">
                        <p class="text-4xl font-bold">
                            {{ kpiValue(widget) }}
                        </p>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Query result
                        </p>
                    </div>

                    <!-- Table -->
                    <div
                        v-else-if="widget.widget_type === 'table'"
                        class="overflow-x-auto"
                    >
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th
                                        v-for="column in widget.result.columns"
                                        :key="column"
                                        class="px-3 py-2 font-medium"
                                    >
                                        {{ column }}
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="(row, rowIndex) in widget.result
                                        .rows"
                                    :key="rowIndex"
                                    class="border-b last:border-0"
                                >
                                    <td
                                        v-for="column in widget.result.columns"
                                        :key="column"
                                        class="px-3 py-2"
                                    >
                                        {{ formatCell(row[column]) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <p class="mt-3 text-xs text-muted-foreground">
                            {{ widget.result.row_count }} rows
                        </p>
                    </div>

                    <!-- Charts -->
                    <div v-else>
                        <DashboardWidgetChart
                            v-if="widget.result.columns.length >= 2"
                            :chart-type="widget.widget_type"
                            :data="chartRows(widget)"
                        />
                        <p v-else class="text-sm text-muted-foreground">
                            This chart needs at least two query columns.
                        </p>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
