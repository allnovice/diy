<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface WorkspaceColumn {
    id: number;
    label: string;
    key: string;
    type: string;
    is_unique: boolean;
    is_required: boolean;
    is_visible: boolean;
    sort_order: number;
}

const props = defineProps<{
    workspace: {
        id: number;
        name: string;
        description: string | null;
        columns: WorkspaceColumn[];
    };
records: {
    data: {
        id: number;
        data: Record<string, string | number | boolean | null>;
        created_at: string;
        updated_at: string;
    }[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
};
filters: {
    search: string | null;
};
}>();

const showColumnManager = ref(false);

const search = ref(props.filters.search ?? '');
const sortColumn = ref(
    new URLSearchParams(window.location.search).get('sort') ?? 'created_at'
);

const sortDirection = ref<'asc' | 'desc'>(
    new URLSearchParams(window.location.search).get('direction') === 'asc'
        ? 'asc'
        : 'desc'
);
function sortRecords(key: string) {
    if (sortColumn.value === key) {
        sortDirection.value =
            sortDirection.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortColumn.value = key;
        sortDirection.value = 'asc';
    }
searchRecords();
}
function searchRecords() {
    router.get(
        `/workspace/${props.workspace.id}`,
        {
    search: search.value,
    sort: sortColumn.value,
    direction: sortDirection.value,
},
        {
            preserveState: true,
            preserveScroll: true,
        },
    );
}

const columnForm = useForm({
    label: '',
    type: 'text',
});

function addColumn() {
    columnForm.post(`/workspace/${props.workspace.id}/columns`, {
        preserveScroll: true,
        onSuccess: () => columnForm.reset('label'),
    });
}

function updateColumn(column: WorkspaceColumn, data: object) {
    router.patch(`/workspace-columns/${column.id}`, data, {
        preserveScroll: true,
    });
}

function deleteColumn(column: WorkspaceColumn) {
    if (column.is_unique) return;

    if (!confirm(`Delete "${column.label}" and all its saved values?`)) {
        return;
    }

    router.delete(`/workspace-columns/${column.id}`, {
        preserveScroll: true,
    });
}

function moveColumn(index: number, direction: number) {
    const columns = [...props.workspace.columns];
    const target = index + direction;

    if (target < 0 || target >= columns.length) return;

    [columns[index], columns[target]] = [columns[target], columns[index]];

    router.post(
        `/workspace/${props.workspace.id}/columns/reorder`,
        { columns: columns.map(column => column.id) },
        { preserveScroll: true },
    );
}
function downloadTemplate() {
    window.location.href = `/workspace/${props.workspace.id}/template`;
}

interface PreviewRow {
    line: number;
    values: string[];
    duplicate: boolean;
    error: string | null;
}
const editingRecordId = ref<number | null>(null);
const editData = ref<Record<string, string>>({});
function startEditing(record: any) {
    editingRecordId.value = record.id;
    editData.value = { ...record.data };
}

function cancelEditing() {
    editingRecordId.value = null;
    editData.value = {};
}
function saveRecord(recordId: number) {
    router.patch(
        `/workspace/${props.workspace.id}/records/${recordId}`,
        editData.value,
        {
            preserveScroll: true,
            onSuccess: () => {
                editingRecordId.value = null;
                editData.value = {};
            },
        },
    );
}
function deleteRecord(recordId: number) {
    if (!confirm('Are you sure you want to delete this record?')) {
        return;
    }

    router.delete(
        `/workspace/${props.workspace.id}/records/${recordId}`,
        {
            preserveScroll: true,
        },
    );
}
const csvFile = ref<File | null>(null);
const csvPreview = ref<PreviewRow[]>([]);
const csvError = ref('');
const importMode = ref<'skip' | 'update'>('skip');
function parseCsv(text: string): string[][] {
    const rows: string[][] = [];
    let row: string[] = [];
    let value = '';
    let quoted = false;

    text = text.replace(/^\uFEFF/, '');

    for (let i = 0; i < text.length; i++) {
        const char = text[i];

        if (char === '"') {
            if (quoted && text[i + 1] === '"') {
                value += '"';
                i++;
            } else {
                quoted = !quoted;
            }
        } else if (char === ',' && !quoted) {
            row.push(value);
            value = '';
        } else if ((char === '\n' || char === '\r') && !quoted) {
            if (char === '\r' && text[i + 1] === '\n') i++;

            row.push(value);

            if (row.some(cell => cell.trim() !== '')) {
                rows.push(row);
            }

            row = [];
            value = '';
        } else {
            value += char;
        }
    }

    row.push(value);

    if (row.some(cell => cell.trim() !== '')) {
        rows.push(row);
    }

    return rows;
}

async function previewCsv(file: File) {
    csvFile.value = file;
    csvPreview.value = [];
    csvError.value = '';

    const rows = parseCsv(await file.text());

    if (rows.length < 2) {
        csvError.value = 'CSV contains no records.';
        return;
    }

    const columns = props.workspace.columns.filter(c => !c.is_system);
    const headers = rows[0].map(value => value.trim());

    if (JSON.stringify(headers) !== JSON.stringify(columns.map(c => c.label))) {
        csvError.value = 'CSV headers do not match the current workspace template.';
        return;
    }

    const identifier = columns.find(column => column.is_unique);
    const seen = new Set<string>();
const response = identifier
    ? await fetch(`/workspace/${props.workspace.id}/check-duplicates`, {
        method: 'POST',
headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-XSRF-TOKEN': decodeURIComponent(
        document.cookie
            .split('; ')
            .find(row => row.startsWith('XSRF-TOKEN='))
            ?.split('=')[1] ?? ''
    ),
},
        body: JSON.stringify({
            values: rows.slice(1).map(row =>
                (row[columns.indexOf(identifier)] ?? '').trim()
            ),
        }),
    })
    : null;

if (response && !response.ok) {
    csvError.value = `Unable to check existing records (HTTP ${response.status}).`;
    return;
}
const existingValues = new Set(
    response
        ? ((await response.json()).existing as string[]).map(value => value.trim())
        : [],
);

csvPreview.value = rows.slice(1).map((values, index) => {
        let error: string | null = null;
        let duplicate = false;

        if (values.length !== columns.length) {
            error = 'Incorrect number of values.';
        } else {
            for (const [columnIndex, column] of columns.entries()) {
                const value = (values[columnIndex] ?? '').trim();

                if (column.is_required && !value) {
                    error = `${column.label} is required.`;
                    break;
                }

                if (value) {
                    const valid = {
                        number: () => !Number.isNaN(Number(value)),
                        date: () => !Number.isNaN(Date.parse(value)),
                        boolean: () => ['yes', 'no', '1', '0', 'true', 'false'].includes(value.toLowerCase()),
                    }[column.type];

                    if (valid && !valid()) {
                        error = `Invalid ${column.type} value in ${column.label}.`;
                        break;
                    }
                }
            }
        }

        if (!error && identifier) {
            const value = (values[columns.indexOf(identifier)] ?? '').trim();

if (value && (seen.has(value) || existingValues.has(value))) {
    duplicate = true;
}
            if (value) seen.add(value);
        }

        return {
            line: index + 2,
            values,
            duplicate,
            error,
        };
    });
}
function importCsv() {
    if (!csvFile.value) return;

    router.post(
        `/workspace/${props.workspace.id}/import`,
{
    file: csvFile.value,
    mode: importMode.value,
},
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                csvFile.value = null;
                csvPreview.value = [];
                csvError.value = '';
            },
        },
    );
}
function formatDate(value: string | null): string {
    if (!value) return '';

    return new Date(value).toLocaleString('en-PH', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    });
}
</script>

<template>
    <Head :title="workspace.name" />





<div class="space-y-4 p-4 md:p-6">
    <!-- Workspace heading -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">
                {{ workspace.name }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ workspace.description || 'No description provided.' }}
            </p>
        </div>

        <button
            type="button"
            @click="showColumnManager = !showColumnManager"
            class="rounded-md border px-3 py-2 text-sm hover:bg-muted"
        >
            Manage Columns
        </button>
    </div>

    <!-- Search and actions -->
    <div class="flex flex-wrap items-center gap-2">
        <input
            v-model="search"
            type="search"
            placeholder="Search records..."
            class="min-w-0 flex-1 rounded-md border px-3 py-2 text-sm sm:max-w-xs"
            @keyup.enter="searchRecords"
        />

        <button
            type="button"
            class="rounded-md border px-3 py-2 text-sm hover:bg-muted"
            @click="searchRecords"
        >
            Search
        </button>

        <button
            v-if="search"
            type="button"
            class="rounded-md border px-3 py-2 text-sm hover:bg-muted"
            @click="search = ''; searchRecords()"
        >
            Clear
        </button>

        <a
            :href="`/workspace/${workspace.id}/export`"
            class="rounded-md border px-3 py-2 text-sm hover:bg-muted"
        >
            Export CSV
        </a>
    </div>
</div>






            <div v-if="showColumnManager" class="space-y-4 rounded-lg border p-4">
                <h2 class="font-semibold">Manage Columns</h2>

                <form @submit.prevent="addColumn" class="flex flex-wrap gap-2">
                    <input
                        v-model="columnForm.label"
                        placeholder="New column name"
                        class="min-w-48 flex-1 rounded-md border px-3 py-2"
                        required
                    />

                    <select
                        v-model="columnForm.type"
                        class="rounded-md border px-3 py-2"
                    >
                        <option value="text">Text</option>
                        <option value="number">Number</option>
                        <option value="date">Date</option>
                        <option value="boolean">Yes/No</option>
                    </select>

                    <button
                        type="submit"
                        :disabled="columnForm.processing"
                        class="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:opacity-50"
                    >
                        Add Column
                    </button>
                </form>

                <p v-if="columnForm.errors.label" class="text-sm text-red-500">
                    {{ columnForm.errors.label }}
                </p>

                <div
                    v-for="(column, index) in workspace.columns"
                    :key="column.id"
                    class="flex flex-wrap items-center gap-3 border-t py-3"
                >
                    <div class="flex gap-1">
                        <button
                            type="button"
                            @click="moveColumn(index, -1)"
                            :disabled="index === 0 || column.is_system"
                            class="rounded border px-2 disabled:opacity-30"
                        >
                            ↑
                        </button>
                        <button
                            type="button"
                            @click="moveColumn(index, 1)"
                            :disabled="index === workspace.columns.length - 1 || column.is_system"
                            class="rounded border px-2 disabled:opacity-30"
                        >
                            ↓
                        </button>
                    </div>

<input
    :value="column.label"
    :disabled="column.is_system"
    @change="updateColumn(column, {
        label: ($event.target as HTMLInputElement).value
    })"
    class="min-w-32 flex-1 rounded-md border px-3 py-2 disabled:opacity-60"
/>

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            :checked="column.is_visible"
                            @change="updateColumn(column, {
                                is_visible: ($event.target as HTMLInputElement).checked
                            })"
                        />
                        Visible
                    </label>

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            :checked="column.is_unique || column.is_required"
                            :disabled="column.is_unique || column.is_system"
                            @change="updateColumn(column, {
                                is_required: ($event.target as HTMLInputElement).checked
                            })"
                        />
                        Required
                    </label>

                    <span v-if="column.is_unique" class="text-xs text-muted-foreground">
                        Unique identifier
                    </span>

                    <button
                        v-if="!column.is_unique && !column.is_system"
                        type="button"
                        @click="deleteColumn(column)"
                        class="rounded-md border border-red-300 px-3 py-2 text-sm text-red-600"
                    >
                        Delete
                    </button>
                </div>
            </div>




<div class="rounded-lg border p-4 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold">Records</h2>
            <p class="text-sm text-muted-foreground">
                {{ records.total }} total records
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="rounded-md border px-3 py-2 text-sm"
                @click="downloadTemplate"
            >
                Download Template
            </button>

            <label class="cursor-pointer rounded-md bg-primary px-3 py-2 text-sm text-primary-foreground">
                Upload CSV
                <input
                    type="file"
                    accept=".csv,text/csv"
                    class="hidden"
                    @change="(event) => {
                        const file = (event.target as HTMLInputElement).files?.[0];
                        if (file) previewCsv(file);
                    }"
                />
            </label>
        </div>
    </div>

    <div v-if="csvError" class="rounded-md border border-destructive p-3 text-sm text-destructive">
        {{ csvError }}
    </div>

    <div v-if="csvPreview.length" class="space-y-3">
        <div class="flex flex-wrap gap-4 text-sm">
            <span>
                Valid: {{ csvPreview.filter(r => !r.error && !r.duplicate).length }}
            </span>
            <span class="text-destructive">
                Duplicates: {{ csvPreview.filter(r => r.duplicate).length }}
            </span>
            <span class="text-destructive">
                Errors: {{ csvPreview.filter(r => r.error).length }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">

<thead class="bg-muted">
    <tr>
        <th class="border-b p-2">Row</th>
        <th
            v-for="column in workspace.columns"
            :key="column.id"
            class="border-b p-2"
        >
            {{ column.label }}
        </th>
        <th class="border-b p-2">Status</th>
    </tr>
</thead>

                <tbody>
                    <tr
                        v-for="row in csvPreview"
                        :key="row.line"
                        class="border-b"
                    >
                        <td class="p-2">{{ row.line }}</td>
                        <td
                            v-for="(value, index) in row.values"
                            :key="index"
                            class="p-2"
                        >
                            {{ value }}
                        </td>
                        <td class="p-2">
                            <span v-if="row.error" class="text-destructive">
                                {{ row.error }}
                            </span>
                            <span v-else-if="row.duplicate" class="text-destructive">
                                Duplicate
                            </span>
                            <span v-else class="text-green-600">
                                Ready
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
<div class="flex flex-wrap items-center gap-4 text-sm">
    <span class="font-medium">Existing records:</span>

    <label class="flex items-center gap-2">
        <input
            v-model="importMode"
            type="radio"
            value="skip"
        />
        Skip existing
    </label>

    <label class="flex items-center gap-2">
        <input
            v-model="importMode"
            type="radio"
            value="update"
        />
        Update existing
    </label>
</div>
        <button
            type="button"
            class="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground disabled:opacity-50"
            :disabled="!csvFile || csvPreview.some(r => r.error)"
            @click="importCsv"
        >
            Confirm Import
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-max border-collapse text-left text-sm">


<thead class="bg-muted">
    <tr>
        <th
            v-for="column in workspace.columns.filter(c => c.is_visible)"
            :key="column.id"
            class="border-b p-3 cursor-pointer hover:bg-muted/70"
            @click="sortRecords(column.key)"
        >
            {{ column.label }}
            <span v-if="sortColumn === column.key">
                {{ sortDirection === 'asc' ? '↑' : '↓' }}
            </span>
        </th>
<th class="border-b p-2">Actions</th>
    </tr>
</thead>

            <tbody>
                <tr
                    v-for="record in records.data"
                    :key="record.id"
                    class="hover:bg-muted/50"
                >
<td
    v-for="column in workspace.columns.filter(c => c.is_visible)"
    :key="column.id"
    class="border-b p-2"
>
    <template v-if="editingRecordId === record.id && !column.is_unique && !column.is_system">
        <input
            v-model="editData[column.key]"
            :type="column.type === 'number' ? 'number' : column.type === 'date' ? 'date' : 'text'"
            class="w-full rounded border px-2 py-1"
        />
    </template>

    <template v-else>
        {{
            column.key === 'created_at'
                ? formatDate(record.created_at)
                : column.key === 'updated_at'
                    ? formatDate(record.updated_at)
                    : record.data?.[column.key] ?? ''
        }}
    </template>
</td>
                
<td class="border-b p-2 whitespace-nowrap">
    <template v-if="editingRecordId === record.id">
        <button
            type="button"
            @click="saveRecord(record.id)"
            class="rounded bg-primary px-3 py-1 text-primary-foreground"
        >
            Save
        </button>

        <button
            type="button"
            @click="cancelEditing"
            class="ml-2 rounded border px-3 py-1"
        >
            Cancel
        </button>
    </template>

<template v-else>
    <button
        type="button"
        @click="startEditing(record)"
        class="rounded border px-3 py-1"
    >
        Edit
    </button>

    <button
        type="button"
        @click="deleteRecord(record.id)"
        class="ml-2 rounded border border-destructive px-3 py-1 text-destructive"
    >
        Delete
    </button>
</template>

</td>
                </tr>
                <tr v-if="records.data.length === 0">
                    <td
                        :colspan="Math.max(workspace.columns.filter(c => c.is_visible).length, 1)"
                        class="p-8 text-center text-muted-foreground"
                    >
                        No records yet.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap gap-2">
        <Link
            v-for="link in records.links"
            :key="link.label"
            :href="link.url ?? '#'"
            v-html="link.label"
            class="rounded border px-3 py-1 text-sm"
            :class="{
                'bg-primary text-primary-foreground': link.active,
                'pointer-events-none opacity-40': !link.url
            }"
        />
    </div>
</div>


        
    
</template>
