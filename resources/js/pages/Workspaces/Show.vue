<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import type { RequestPayload } from '@inertiajs/core';
import { onMounted, onUnmounted, ref } from 'vue';
import QrScanner from '@/components/QrScanner.vue';
import {
    Pencil,
    History,
    Trash2,
    Save,
    XSquare,
    QrCode,
    Eye,
    ScanQrCode,
    GitMerge,
    GitBranch,
    Paperclip,
    Table,
    AppWindow,
    Plus,
} from '@lucide/vue';

interface WorkspaceColumn {
    id: number;
    label: string;
    key: string;
    type: string;
    is_system: boolean;
    is_unique: boolean;
    is_required: boolean;
    is_visible: boolean;
    sort_order: number;
    settings?: {
        format?: 'number' | 'currency';
        currency?: string;
        decimals?: number;
        thousands_separator?: boolean;
        true_label?: string;
        false_label?: string;
        default_value?: '' | 'true' | 'false';
        alignment?: 'left' | 'center' | 'right';
        header_alignment?: 'left' | 'center' | 'right';
        date_format?:
            | 'MM-DD-YYYY'
            | 'YYYY-MM-DD'
            | 'MM/DD/YYYY'
            | 'DD/MM/YYYY'
            | 'MMM D, YYYY'
            | 'MMMM D, YYYY'
            | 'D MMMM YYYY';
        accepted_types?: string[];
        max_size?: number;
    } | null;
}

const props = defineProps<{
    workspace: {
        id: number;
        name: string;
        description: string | null;
        qr_enabled: boolean;
        identifier_type: string;
        columns: WorkspaceColumn[];
    };
    records: {
        data: {
            id: number;
            group_id: number | null;
            qr_token: string;
            data: Record<string, string | number | boolean | null>;
            created_at: string;
            updated_at: string;
            files: {
                id: number;
                workspace_column_id: number;
                original_name: string;
                mime_type: string;
                size: number;
            }[];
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
const showCreateRecord = ref(false);
const showRecordHistory = ref(false);
const historyRecordId = ref<number | null>(null);
interface RecordVersion {
    id: number;
    version_number: number;
    data: Record<string, string>;
    user: string;
    created_at: string;
}

const recordVersions = ref<RecordVersion[]>([]);
const historyLoading = ref(false);
const historyError = ref('');

const showQrScanner = ref(false);
const scanningRecord = ref<Record<string, any> | null>(null);
const qrResult = ref<'success' | 'failed' | null>(null);
const openQrMenuRecordId = ref<number | null>(null);
const openEditMenuRecordId = ref<number | null>(null);
const recordMenuPosition = ref({
    top: 0,
    left: 0,
});

function toggleEditMenu(recordId: number, event: MouseEvent) {
    if (openEditMenuRecordId.value === recordId) {
        openEditMenuRecordId.value = null;
        return;
    }

    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();

    const menuHeight = 48;
    const menuWidth = 84;

    recordMenuPosition.value = {
        top:
            rect.bottom + menuHeight > window.innerHeight
                ? rect.top - menuHeight
                : rect.bottom + 4,
        left: Math.max(
            8,
            Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8),
        ),
    };

    openEditMenuRecordId.value = recordId;
    openQrMenuRecordId.value = null;
}

function toggleQrMenu(recordId: number, event: MouseEvent) {
    if (openQrMenuRecordId.value === recordId) {
        openQrMenuRecordId.value = null;
        return;
    }

    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();

    const menuHeight = 48;
    const menuWidth = 80;

    recordMenuPosition.value = {
        top:
            rect.bottom + menuHeight > window.innerHeight
                ? rect.top - menuHeight
                : rect.bottom + 4,
        left: Math.max(
            8,
            Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8),
        ),
    };

    openQrMenuRecordId.value = recordId;
    openEditMenuRecordId.value = null;
}

function handleRecordMenuOutside(event: MouseEvent) {
    const target = event.target as HTMLElement;

    if (!target.closest('[data-record-menu]')) {
        openEditMenuRecordId.value = null;
        openQrMenuRecordId.value = null;
    }
}
function startQrScan(record: Record<string, any>) {
    scanningRecord.value = record;
    qrResult.value = null;
    showQrScanner.value = true;
}

function mergeRecords() {
    router.post(
        `/workspace/${props.workspace.id}/groups`,
        {
            record_ids: selectedRecordIds.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedRecordIds.value = [];
            },
        },
    );
}

function unmergeRecords() {
    const selectedGroup = props.records.data.find(
        (record) =>
            selectedRecordIds.value.includes(record.id) &&
            record.group_id !== null,
    );

    if (!selectedGroup?.group_id) return;

    router.delete(
        `/workspace/${props.workspace.id}/groups/${selectedGroup.group_id}`,
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedRecordIds.value = [];
            },
        },
    );
}
function uploadFiles() {
    const recordId = selectedRecordIds.value[0];

    if (!recordId || !selectedFileColumnId.value) return;

    fileInput.value?.click();
}

async function handleFileUpload(event: Event) {
    const input = event.target as HTMLInputElement;
    const files = input.files;

    if (!files?.length) return;

    const recordId = selectedRecordIds.value[0];
    const columnId = selectedFileColumnId.value;

    if (!recordId || !columnId) return;

    const formData = new FormData();

    Array.from(files).forEach((file) => {
        formData.append('files[]', file);
    });

    try {
        const response = await fetch(
            `/workspace/${props.workspace.id}/records/${recordId}/columns/${columnId}/files`,
            {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN':
                        document.querySelector<HTMLMetaElement>(
                            'meta[name="csrf-token"]',
                        )?.content ?? '',
                },
                body: formData,
            },
        );

        if (!response.ok) {
            const result = await response.json();
            alert(result.message || 'File upload failed.');
            return;
        }

        router.reload();
    } catch {
        alert('File upload failed.');
    } finally {
        input.value = '';
    }
}
async function handleQrScanned(value: string) {
    showQrScanner.value = false;

    if (!scanningRecord.value) {
        return;
    }

    try {
        const response = await fetch(
            `/workspace/${props.workspace.id}/records/${scanningRecord.value.id}/qr/scan`,
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN':
                        document.querySelector<HTMLMetaElement>(
                            'meta[name="csrf-token"]',
                        )?.content ?? '',
                },
                body: JSON.stringify({ token: value }),
            },
        );

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message ?? 'Verification failed.');
        }

        qrResult.value = result.verified ? 'success' : 'failed';

        if (result.verified) {
            router.reload({ only: ['records'] });
        }
    } catch (error) {
        console.error('QR verification error:', error);
        qrResult.value = 'failed';
    }
}

const expandedFormatting = ref<number | null>(null);
const csvFileInput = ref<HTMLInputElement | null>(null);

function handleManageColumns() {
    showColumnManager.value = !showColumnManager.value;
}

function handleUploadCsv() {
    csvFileInput.value?.click();
}

onMounted(() => {
    window.addEventListener('workspace:manage-columns', handleManageColumns);
    window.addEventListener('workspace:upload-csv', handleUploadCsv);
    window.addEventListener('keydown', handleEditKeydown);
    document.addEventListener('click', handleRecordMenuOutside);
});

onUnmounted(() => {
    window.removeEventListener('workspace:manage-columns', handleManageColumns);
    window.removeEventListener('workspace:upload-csv', handleUploadCsv);
    window.removeEventListener('keydown', handleEditKeydown);
    document.removeEventListener('click', handleRecordMenuOutside);
});

const search = ref(props.filters.search ?? '');
const sortColumn = ref(
    new URLSearchParams(window.location.search).get('sort') ?? 'created_at',
);
const selectedRecordIds = ref<number[]>([]);
const selectedFileColumnId = ref<number | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);
const sortDirection = ref<'asc' | 'desc'>(
    new URLSearchParams(window.location.search).get('direction') === 'asc'
        ? 'asc'
        : 'desc',
);
function sortRecords(key: string) {
    if (sortColumn.value === key) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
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
const newRecordData = ref<Record<string, string>>({});
const pendingFiles = ref<File[]>([]);
const pendingFileInput = ref<HTMLInputElement | null>(null);
const pendingFileColumnId = ref<number | null>(null);
const showCreateMenu = ref(false);
function openCreateRecord() {
    newRecordData.value = {};

    props.workspace.columns
        .filter((column) => !column.is_system && column.type !== 'file')
        .forEach((column) => {
            newRecordData.value[column.key] =
                column.type === 'boolean'
                    ? (column.settings?.default_value ?? '')
                    : '';
        });

    showCreateRecord.value = true;
}
function handleAddRecordClick(event: MouseEvent) {
    const fileColumns = props.workspace.columns.filter(
        (column) => column.type === 'file',
    );

    if (
        props.workspace.identifier_type === 'manual' ||
        fileColumns.length === 0
    ) {
        openCreateRecord();
        return;
    }

    if (showCreateMenu.value) {
        showCreateMenu.value = false;
        return;
    }

    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();

    const menuHeight = 48;
    const menuWidth = 84;

    recordMenuPosition.value = {
        top:
            rect.bottom + menuHeight > window.innerHeight
                ? rect.top - menuHeight
                : rect.bottom + 4,
        left: Math.max(
            8,
            Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8),
        ),
    };

    showCreateMenu.value = true;
}

function startFileFirstCreate() {
    showCreateMenu.value = false;

    const fileColumns = props.workspace.columns.filter(
        (column) => column.type === 'file',
    );

    if (fileColumns.length === 1) {
        pendingFileColumnId.value = fileColumns[0].id;
        pendingFileInput.value?.click();
    }
}
function handlePendingFileSelection(event: Event) {
    const input = event.target as HTMLInputElement;

    if (!input.files?.length) return;

    pendingFiles.value = Array.from(input.files);

    openCreateRecord();

    input.value = '';
}
async function uploadPendingFiles(recordId: number): Promise<boolean> {
    if (!pendingFiles.value.length) return true;

    if (!pendingFileColumnId.value) {
        alert('Please select a File column.');
        return false;
    }

    const formData = new FormData();

    pendingFiles.value.forEach((file) => {
        formData.append('files[]', file);
    });

    try {
        const response = await fetch(
            `/workspace/${props.workspace.id}/records/${recordId}/columns/${pendingFileColumnId.value}/files`,
            {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN':
                        document.querySelector<HTMLMetaElement>(
                            'meta[name="csrf-token"]',
                        )?.content ?? '',
                },
                body: formData,
            },
        );

        if (!response.ok) {
            const result = await response.json();
            alert(result.message || 'File upload failed.');
            return false;
        }

        return true;
    } catch {
        alert('File upload failed.');
        return false;
    }
}
const creatingRecord = ref(false);
function createRecord() {
    if (creatingRecord.value) return;

    creatingRecord.value = true;

    router.post(
        `/workspace/${props.workspace.id}/records`,
        {
            data: newRecordData.value,
        },
        {
            preserveScroll: true,
            onSuccess: async (page) => {
                const flash = page.props.flash as {
                    created_record_id?: number;
                };

                const recordId = flash.created_record_id;

                if (pendingFiles.value.length && recordId) {
                    await uploadPendingFiles(recordId);
                }

                pendingFiles.value = [];
                pendingFileColumnId.value = null;
                showCreateRecord.value = false;
                newRecordData.value = {};
                router.reload();
            },
            onFinish: () => {
                creatingRecord.value = false;
            },
        },
    );
}
const columnForm = useForm({
    label: '',
    type: 'text',
    settings: {
        true_label: 'Yes',
        false_label: 'No',
        default_value: '',
        accepted_types: ['pdf', 'jpg', 'jpeg', 'png'],
        max_size: 10,
    },
});
function addColumn() {
    columnForm.post(`/workspace/${props.workspace.id}/columns`, {
        preserveScroll: true,
        onSuccess: () => columnForm.reset('label'),
    });
}

function updateColumn(column: WorkspaceColumn, data: RequestPayload) {
    router.patch(`/workspace-columns/${column.id}`, data, {
        preserveScroll: true,
    });
}

function updateNumberSettings(
    column: WorkspaceColumn,
    changes: Partial<NonNullable<WorkspaceColumn['settings']>>,
) {
    updateColumn(column, {
        settings: {
            format: 'number',
            currency: 'PHP',
            decimals: 2,
            thousands_separator: true,
            ...column.settings,
            ...changes,
        },
    });
}

function updateBooleanSettings(
    column: WorkspaceColumn,
    changes: Partial<NonNullable<WorkspaceColumn['settings']>>,
) {
    updateColumn(column, {
        settings: {
            true_label: 'Yes',
            false_label: 'No',
            ...column.settings,
            ...changes,
        },
    });
}

function updateColumnAlignment(
    column: WorkspaceColumn,
    alignment: 'left' | 'center' | 'right',
) {
    updateColumn(column, {
        settings: {
            ...column.settings,
            alignment,
        },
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
        { columns: columns.map((column) => column.id) },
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
const popupEditRecordId = ref<number | null>(null);

function startPopupEditing(record: any) {
    popupEditRecordId.value = record.id;
    editData.value = { ...record.data };
}
function startEditing(record: any) {
    editingRecordId.value = record.id;
    editData.value = { ...record.data };
}

function cancelEditing() {
    editingRecordId.value = null;
    editData.value = {};
}
function handleEditKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape' && editingRecordId.value !== null) {
        cancelEditing();
    }
}

function saveRecord(recordId: number) {
    router.patch(
        `/workspace/${props.workspace.id}/records/${recordId}`,
        editData.value,
        {
            preserveScroll: true,
            onSuccess: () => {
                editingRecordId.value = null;
                popupEditRecordId.value = null;
                editData.value = {};
            },
        },
    );
}
function deleteRecord(recordId: number) {
    if (!confirm('Are you sure you want to delete this record?')) {
        return;
    }

    router.delete(`/workspace/${props.workspace.id}/records/${recordId}`, {
        preserveScroll: true,
    });
}
async function openRecordHistory(recordId: number) {
    historyRecordId.value = recordId;
    showRecordHistory.value = true;
    historyLoading.value = true;
    historyError.value = '';
    recordVersions.value = [];

    try {
        const response = await fetch(
            `/workspace/${props.workspace.id}/records/${recordId}/history`,
            {
                headers: {
                    Accept: 'application/json',
                },
            },
        );

        if (!response.ok) {
            throw new Error('Unable to load record history.');
        }

        recordVersions.value = await response.json();
    } catch {
        historyError.value = 'Failed to load record history.';
    } finally {
        historyLoading.value = false;
    }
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

            if (row.some((cell) => cell.trim() !== '')) {
                rows.push(row);
            }

            row = [];
            value = '';
        } else {
            value += char;
        }
    }

    row.push(value);

    if (row.some((cell) => cell.trim() !== '')) {
        rows.push(row);
    }

    return rows;
}

async function previewCsv(file: File) {
    csvFile.value = file;
    csvPreview.value = [];
    csvError.value = '';

    const buffer = await file.arrayBuffer();

    let text = new TextDecoder('utf-8').decode(buffer);

    if (text.includes('\uFFFD')) {
        text = new TextDecoder('windows-1252').decode(buffer);
    }

    const rows = parseCsv(text);

    if (rows.length < 2) {
        csvError.value = 'CSV contains no records.';
        return;
    }

    const columns = props.workspace.columns.filter((c) => !c.is_system);
    const headers = rows[0].map((value) => value.trim());

    if (
        JSON.stringify(headers) !== JSON.stringify(columns.map((c) => c.label))
    ) {
        csvError.value =
            'CSV headers do not match the current workspace template.';
        return;
    }

    const identifier = columns.find((column) => column.is_unique);
    const seen = new Set<string>();
    const response = identifier
        ? await fetch(`/workspace/${props.workspace.id}/check-duplicates`, {
              method: 'POST',
              headers: {
                  'Content-Type': 'application/json',
                  Accept: 'application/json',
                  'X-Requested-With': 'XMLHttpRequest',
                  'X-XSRF-TOKEN': decodeURIComponent(
                      document.cookie
                          .split('; ')
                          .find((row) => row.startsWith('XSRF-TOKEN='))
                          ?.split('=')[1] ?? '',
                  ),
              },
              body: JSON.stringify({
                  values: rows
                      .slice(1)
                      .map((row) =>
                          (row[columns.indexOf(identifier)] ?? '').trim(),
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
            ? ((await response.json()).existing as string[]).map((value) =>
                  value.trim(),
              )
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
                        boolean: () =>
                            ['yes', 'no', '1', '0', 'true', 'false'].includes(
                                value.toLowerCase(),
                            ),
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
function formatDateColumn(
    column: WorkspaceColumn,
    value: string | null | undefined,
): string {
    if (!value) return '';

    const datePart = value.slice(0, 10);
    const [year, month, day] = datePart.split('-').map(Number);

    const date = new Date(year, month - 1, day);

    if (
        !Number.isFinite(date.getTime()) ||
        date.getFullYear() !== year ||
        date.getMonth() !== month - 1 ||
        date.getDate() !== day
    ) {
        return value;
    }

    const format = column.settings?.date_format ?? 'MM-DD-YYYY';

    const monthsShort = [
        'Jan',
        'Feb',
        'Mar',
        'Apr',
        'May',
        'Jun',
        'Jul',
        'Aug',
        'Sep',
        'Oct',
        'Nov',
        'Dec',
    ];

    const monthsLong = [
        'January',
        'February',
        'March',
        'April',
        'May',
        'June',
        'July',
        'August',
        'September',
        'October',
        'November',
        'December',
    ];

    const yyyy = String(year);
    const mm = String(month).padStart(2, '0');
    const dd = String(day).padStart(2, '0');

    switch (format) {
        case 'YYYY-MM-DD':
            return `${yyyy}-${mm}-${dd}`;
        case 'MM/DD/YYYY':
            return `${mm}/${dd}/${yyyy}`;
        case 'DD/MM/YYYY':
            return `${dd}/${mm}/${yyyy}`;
        case 'MMM D, YYYY':
            return `${monthsShort[month - 1]} ${day}, ${yyyy}`;
        case 'MMMM D, YYYY':
            return `${monthsLong[month - 1]} ${day}, ${yyyy}`;
        case 'D MMMM YYYY':
            return `${day} ${monthsLong[month - 1]} ${yyyy}`;
        case 'MM-DD-YYYY':
        default:
            return `${mm}-${dd}-${yyyy}`;
    }
}
function formatColumnValue(
    column: WorkspaceColumn,
    value: string | number | null | undefined,
): string {
    if (value === null || value === undefined || String(value).trim() === '') {
        return '';
    }

    const number = Number(value);

    if (!Number.isFinite(number)) {
        return String(value);
    }

    const decimals = column.settings?.decimals ?? 2;

    const options: Intl.NumberFormatOptions = {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
        useGrouping: column.settings?.thousands_separator ?? true,
    };

    if (column.settings?.format === 'currency') {
        options.style = 'currency';
        options.currency = column.settings.currency ?? 'PHP';
    }

    return new Intl.NumberFormat('en-PH', options).format(number);
}
function updateHeaderAlignment(
    column: WorkspaceColumn,
    alignment: 'left' | 'center' | 'right',
) {
    updateColumn(column, {
        settings: {
            ...column.settings,
            header_alignment: alignment,
        },
    });
}
function updateDateSettings(
    column: WorkspaceColumn,
    date_format: NonNullable<WorkspaceColumn['settings']>['date_format'],
) {
    updateColumn(column, {
        settings: {
            ...column.settings,
            date_format,
        },
    });
}
</script>

<template>
    <Head :title="workspace.name" />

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
                class="rounded-md border border-input bg-background px-3 py-2 text-foreground"
            >
                <option value="text" class="bg-background text-foreground">
                    Text
                </option>
                <option value="number" class="bg-background text-foreground">
                    Number
                </option>
                <option value="date" class="bg-background text-foreground">
                    Date
                </option>
                <option value="boolean" class="bg-background text-foreground">
                    Boolean
                </option>
                <option value="file" class="bg-background text-foreground">
                    File
                </option>
            </select>

            <template v-if="columnForm.type === 'boolean'">
                <input
                    v-model="columnForm.settings.true_label"
                    placeholder="True label"
                    class="w-32 rounded-md border bg-background px-3 py-2"
                    required
                />

                <input
                    v-model="columnForm.settings.false_label"
                    placeholder="False label"
                    class="w-32 rounded-md border bg-background px-3 py-2"
                    required
                />

                <select
                    v-model="columnForm.settings.default_value"
                    class="rounded-md border bg-background px-3 py-2"
                >
                    <option value="">No default</option>
                    <option value="true">
                        {{ columnForm.settings.true_label || 'True' }}
                    </option>
                    <option value="false">
                        {{ columnForm.settings.false_label || 'False' }}
                    </option>
                </select>
            </template>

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
            <div class="flex flex-wrap items-center gap-3">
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
                        :disabled="
                            index === workspace.columns.length - 1 ||
                            column.is_system
                        "
                        class="rounded border px-2 disabled:opacity-30"
                    >
                        ↓
                    </button>
                </div>

                <input
                    :value="column.label"
                    :disabled="column.is_system"
                    @change="
                        updateColumn(column, {
                            label: ($event.target as HTMLInputElement).value,
                        })
                    "
                    class="min-w-32 flex-1 rounded-md border px-3 py-2 disabled:opacity-60"
                />

                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        :checked="column.is_visible"
                        @change="
                            updateColumn(column, {
                                is_visible: ($event.target as HTMLInputElement)
                                    .checked,
                            })
                        "
                    />
                    Visible
                </label>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        :checked="column.is_unique || column.is_required"
                        :disabled="column.is_unique || column.is_system"
                        @change="
                            updateColumn(column, {
                                is_required: ($event.target as HTMLInputElement)
                                    .checked,
                            })
                        "
                    />
                    Required
                </label>

                <span
                    v-if="column.is_unique"
                    class="text-xs text-muted-foreground"
                >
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
                <button
                    v-if="column.type === 'number'"
                    type="button"
                    @click="
                        expandedFormatting =
                            expandedFormatting === column.id ? null : column.id
                    "
                    class="rounded-md border px-3 py-2 text-sm"
                >
                    {{
                        expandedFormatting === column.id
                            ? 'Hide Formatting'
                            : 'Number Formatting'
                    }}
                </button>
                <button
                    v-if="column.type === 'boolean'"
                    type="button"
                    @click="
                        expandedFormatting =
                            expandedFormatting === column.id ? null : column.id
                    "
                    class="rounded-md border px-3 py-2 text-sm"
                >
                    {{
                        expandedFormatting === column.id
                            ? 'Hide Formatting'
                            : 'Boolean Formatting'
                    }}
                </button>
            </div>
            <div
                v-if="
                    expandedFormatting === column.id && column.type === 'number'
                "
                class="ml-10 space-y-3 rounded-md border bg-muted/30 p-4"
            >
                <h3 class="text-sm font-semibold">Number Formatting</h3>

                <div class="flex flex-wrap gap-3">
                    <label class="space-y-1 text-sm">
                        <span class="block">Format</span>
                        <select
                            :value="column.settings?.format ?? 'number'"
                            @change="
                                updateNumberSettings(column, {
                                    format: ($event.target as HTMLSelectElement)
                                        .value as 'number' | 'currency',
                                })
                            "
                            class="rounded-md border px-3 py-2"
                        >
                            <option value="number">Number</option>
                            <option value="currency">Currency</option>
                        </select>
                    </label>

                    <label
                        v-if="column.settings?.format === 'currency'"
                        class="space-y-1 text-sm"
                    >
                        <span class="block">Currency</span>
                        <select
                            :value="column.settings?.currency ?? 'PHP'"
                            @change="
                                updateNumberSettings(column, {
                                    currency: (
                                        $event.target as HTMLSelectElement
                                    ).value,
                                })
                            "
                            class="rounded-md border px-3 py-2"
                        >
                            <option value="PHP">PHP (₱)</option>
                            <option value="USD">USD ($)</option>
                            <option value="EUR">EUR (€)</option>
                            <option value="GBP">GBP (£)</option>
                            <option value="JPY">JPY (¥)</option>
                            <option value="CAD">CAD ($)</option>
                            <option value="AUD">AUD ($)</option>
                            <option value="SGD">SGD ($)</option>
                        </select>
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="block">Decimal places</span>
                        <select
                            :value="column.settings?.decimals ?? 2"
                            @change="
                                updateNumberSettings(column, {
                                    decimals: Number(
                                        ($event.target as HTMLSelectElement)
                                            .value,
                                    ),
                                })
                            "
                            class="rounded-md border px-3 py-2"
                        >
                            <option value="0">0</option>
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                            <option value="4">4</option>
                        </select>
                    </label>

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            :checked="
                                column.settings?.thousands_separator ?? true
                            "
                            @change="
                                updateNumberSettings(column, {
                                    thousands_separator: (
                                        $event.target as HTMLInputElement
                                    ).checked,
                                })
                            "
                        />
                        Thousands separator
                    </label>
                </div>
            </div>

            <div
                v-if="
                    expandedFormatting === column.id &&
                    column.type === 'boolean'
                "
                class="ml-10 space-y-3 rounded-md border bg-muted/30 p-4"
            >
                <h3 class="text-sm font-semibold">Boolean Formatting</h3>

                <div class="flex flex-wrap gap-3">
                    <label class="space-y-1 text-sm">
                        <span class="block">True label</span>
                        <input
                            :value="column.settings?.true_label ?? 'Yes'"
                            @change="
                                updateBooleanSettings(column, {
                                    true_label: (
                                        $event.target as HTMLInputElement
                                    ).value,
                                })
                            "
                            class="w-40 rounded-md border bg-background px-3 py-2"
                            maxlength="50"
                        />
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="block">False label</span>
                        <input
                            :value="column.settings?.false_label ?? 'No'"
                            @change="
                                updateBooleanSettings(column, {
                                    false_label: (
                                        $event.target as HTMLInputElement
                                    ).value,
                                })
                            "
                            class="w-40 rounded-md border bg-background px-3 py-2"
                            maxlength="50"
                        />
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="block">Default value</span>
                        <select
                            :value="column.settings?.default_value ?? ''"
                            @change="
                                updateBooleanSettings(column, {
                                    default_value: (
                                        $event.target as HTMLSelectElement
                                    ).value as '' | 'true' | 'false',
                                })
                            "
                            class="rounded-md border bg-background px-3 py-2"
                        >
                            <option value="">No default</option>
                            <option value="true">
                                {{ column.settings?.true_label || 'Yes' }}
                            </option>
                            <option value="false">
                                {{ column.settings?.false_label || 'No' }}
                            </option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="ml-10 space-y-3 rounded-md border bg-muted/30 p-4">
                <div class="space-y-1">
                    <h3 class="text-sm font-semibold">Header Alignment</h3>

                    <div class="flex gap-1">
                        <button
                            v-for="alignment in [
                                'left',
                                'center',
                                'right',
                            ] as const"
                            :key="alignment"
                            type="button"
                            @click="updateHeaderAlignment(column, alignment)"
                            :class="[
                                'rounded-md border p-2',
                                (column.settings?.header_alignment ??
                                    'center') === alignment
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-background hover:bg-muted',
                            ]"
                            :title="alignment"
                        >
                            <icon :name="`align-${alignment}`" size="sm" />
                        </button>
                    </div>
                </div>

                <div class="space-y-1">
                    <h3 class="text-sm font-semibold">Data Alignment</h3>

                    <div class="flex gap-1">
                        <button
                            v-for="alignment in [
                                'left',
                                'center',
                                'right',
                            ] as const"
                            :key="alignment"
                            type="button"
                            @click="updateColumnAlignment(column, alignment)"
                            :class="[
                                'rounded-md border p-2',
                                (column.settings?.alignment ?? 'left') ===
                                alignment
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-background hover:bg-muted',
                            ]"
                            :title="alignment"
                        >
                            <icon :name="`align-${alignment}`" size="sm" />
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-if="column.type === 'date'"
                class="mt-3 rounded-md border p-3"
            >
                <h4 class="mb-2 text-sm font-medium">Date Formatting</h4>

                <label class="mb-1 block text-sm text-muted-foreground">
                    Display Format
                </label>

                <select
                    :value="column.settings?.date_format ?? 'MM-DD-YYYY'"
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-foreground"
                    @change="
                        updateDateSettings(
                            column,
                            ($event.target as HTMLSelectElement)
                                .value as NonNullable<
                                WorkspaceColumn['settings']
                            >['date_format'],
                        )
                    "
                >
                    <option value="MM-DD-YYYY">MM-DD-YYYY (11-14-2026)</option>
                    <option value="YYYY-MM-DD">YYYY-MM-DD (2026-11-14)</option>
                    <option value="MM/DD/YYYY">MM/DD/YYYY (11/14/2026)</option>
                    <option value="DD/MM/YYYY">DD/MM/YYYY (14/11/2026)</option>
                    <option value="MMM D, YYYY">
                        MMM D, YYYY (Nov 14, 2026)
                    </option>
                    <option value="MMMM D, YYYY">
                        MMMM D, YYYY (November 14, 2026)
                    </option>
                    <option value="D MMMM YYYY">
                        D MMMM YYYY (14 November 2026)
                    </option>
                </select>
            </div>
        </div>
    </div>

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1"></div>
        </div>
    </div>

    <input
        ref="csvFileInput"
        type="file"
        accept=".csv,text/csv"
        class="hidden"
        @change="
            (event) => {
                const file = (event.target as HTMLInputElement).files?.[0];
                if (file) previewCsv(file);
            }
        "
    />

    <div
        v-if="csvError"
        class="rounded-md border border-destructive p-3 text-sm text-destructive"
    >
        {{ csvError }}
    </div>

    <div v-if="csvPreview.length" class="space-y-3">
        <div class="flex flex-wrap gap-4 text-sm">
            <span>
                Valid:
                {{ csvPreview.filter((r) => !r.error && !r.duplicate).length }}
            </span>
            <span class="text-destructive">
                Duplicates: {{ csvPreview.filter((r) => r.duplicate).length }}
            </span>
            <span class="text-destructive">
                Errors: {{ csvPreview.filter((r) => r.error).length }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="bg-muted">
                    <tr>
                        <th class="w-10 border-b p-2">Select</th>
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
                            <span
                                v-else-if="row.duplicate"
                                class="text-destructive"
                            >
                                Duplicate
                            </span>
                            <span v-else class="text-green-600"> Ready </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center gap-4 text-sm">
            <span class="font-medium">Existing records:</span>

            <label class="flex items-center gap-2">
                <input v-model="importMode" type="radio" value="skip" />
                Skip existing
            </label>

            <label class="flex items-center gap-2">
                <input v-model="importMode" type="radio" value="update" />
                Update existing
            </label>
        </div>
        <button
            type="button"
            class="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground disabled:opacity-50"
            :disabled="!csvFile || csvPreview.some((r) => r.error)"
            @click="importCsv"
        >
            Confirm Import
        </button>
    </div>

    <div class="mb-3 flex items-center gap-2">
        <select
            v-if="selectedRecordIds.length === 1"
            v-model="selectedFileColumnId"
            class="rounded-md border bg-background px-2 py-2 text-sm"
        >
            <option :value="null" disabled>Select File column</option>
            <option
                v-for="column in workspace.columns.filter(
                    (c) => c.type === 'file',
                )"
                :key="column.id"
                :value="column.id"
            >
                {{ column.label }}
            </option>
        </select>

        <button
            v-if="selectedRecordIds.length >= 2"
            type="button"
            title="Merge selected records"
            class="rounded-md border p-2 hover:bg-muted"
            @click="mergeRecords"
        >
            <GitMerge class="h-4 w-4" />
        </button>

        <button
            v-if="
                records.data.some(
                    (record) =>
                        selectedRecordIds.includes(record.id) &&
                        record.group_id !== null,
                )
            "
            type="button"
            title="Unmerge selected group"
            class="rounded-md border p-2 hover:bg-muted"
            @click="unmergeRecords"
        >
            <GitBranch class="h-4 w-4" />
        </button>

        <button
            v-if="
                selectedRecordIds.length === 1 &&
                workspace.columns.some((c) => c.type === 'file')
            "
            type="button"
            title="Upload files"
            aria-label="Upload files"
            :disabled="!selectedFileColumnId"
            class="rounded-md border p-2 hover:bg-muted disabled:opacity-50"
            @click="uploadFiles"
        >
            <Paperclip class="h-4 w-4" />
        </button>

        <div class="relative">
            <button
                type="button"
                title="Create new record"
                aria-label="Create new record"
                class="rounded-md border p-2 hover:bg-muted"
                @click="handleAddRecordClick"
            >
                <Plus class="h-4 w-4" />
            </button>

            <Teleport to="body">
                <div
                    v-if="showCreateMenu"
                    data-record-menu
                    class="fixed z-[100] flex gap-1 rounded-lg border bg-background p-1 shadow-lg"
                    :style="{
                        top: `${recordMenuPosition.top}px`,
                        left: `${recordMenuPosition.left}px`,
                    }"
                >
                    <button
                        type="button"
                        title="Create Record"
                        aria-label="Create Record"
                        class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground"
                        @click="
                            showCreateMenu = false;
                            openCreateRecord();
                        "
                    >
                        <Plus class="size-4" />
                    </button>

                    <button
                        type="button"
                        title="Upload File First"
                        aria-label="Upload File First"
                        class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground"
                        @click="startFileFirstCreate"
                    >
                        <Paperclip class="size-4" />
                    </button>
                </div>
            </Teleport>
        </div>

        <span class="text-sm text-muted-foreground">
            {{ selectedRecordIds.length }} selected
        </span>
    </div>

    <input
        ref="fileInput"
        type="file"
        multiple
        class="hidden"
        @change="handleFileUpload"
    />
    <input
        ref="pendingFileInput"
        type="file"
        multiple
        class="hidden"
        @change="handlePendingFileSelection"
    />

    <div class="overflow-x-auto">
        <table class="w-full min-w-max border-collapse text-left text-sm">
            <thead class="bg-muted">
                <tr>
                    <th class="w-10 border-b p-2"></th>

                    <th
                        v-for="column in workspace.columns.filter(
                            (c) => c.is_visible,
                        )"
                        :key="column.id"
                        :class="[
                            'cursor-pointer border-b p-3 hover:bg-muted/70',
                            {
                                'text-left':
                                    (column.settings?.header_alignment ??
                                        'center') === 'left',
                                'text-center':
                                    (column.settings?.header_alignment ??
                                        'center') === 'center',
                                'text-right':
                                    column.settings?.header_alignment ===
                                    'right',
                            },
                        ]"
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
                    v-for="(record, index) in records.data"
                    :key="record.id"
                    :class="[
                        'hover:bg-muted/50',
                        {
                            'border-t-2 border-t-primary':
                                record.group_id !== null &&
                                (index === 0 ||
                                    records.data[index - 1]?.group_id !==
                                        record.group_id),

                            'border-b-2 border-b-primary':
                                record.group_id !== null &&
                                (index === records.data.length - 1 ||
                                    records.data[index + 1]?.group_id !==
                                        record.group_id),
                        },
                    ]"
                >
                    <td
                        :class="[
                            'border-b p-2 text-center',
                            {
                                'border-l-2 border-l-primary':
                                    record.group_id !== null,
                            },
                        ]"
                    >
                        <input
                            v-model="selectedRecordIds"
                            type="checkbox"
                            :value="record.id"
                            class="rounded border-input"
                        />
                    </td>
                    <td
                        v-for="column in workspace.columns.filter(
                            (c) => c.is_visible,
                        )"
                        :key="column.id"
                        :class="[
                            'border-b p-2 whitespace-pre-line',
                            {
                                'text-left':
                                    (column.settings?.alignment ?? 'left') ===
                                    'left',
                                'text-center':
                                    column.settings?.alignment === 'center',
                                'text-right':
                                    column.settings?.alignment === 'right',
                            },
                        ]"
                    >
                        <template
                            v-if="
                                editingRecordId === record.id &&
                                !column.is_unique &&
                                !column.is_system
                            "
                        >
                            <select
                                v-if="column.type === 'boolean'"
                                v-model="editData[column.key]"
                                :class="[
                                    'w-full rounded border bg-background px-2 py-1 text-foreground',
                                    `text-${column.settings?.alignment ?? 'left'}`,
                                ]"
                            >
                                <option value="true">
                                    {{ column.settings?.true_label || 'Yes' }}
                                </option>
                                <option value="false">
                                    {{ column.settings?.false_label || 'No' }}
                                </option>
                            </select>

                            <input
                                v-else
                                v-model="editData[column.key]"
                                :type="
                                    column.type === 'number'
                                        ? 'number'
                                        : column.type === 'date'
                                          ? 'date'
                                          : 'text'
                                "
                                :class="[
                                    'w-full rounded border px-2 py-1',
                                    `text-${column.settings?.alignment ?? 'left'}`,
                                ]"
                            />
                        </template>

                        <template v-else>
                            <template v-if="column.type === 'file'">
                                <div class="flex flex-col gap-1">
                                    <a
                                        v-for="file in record.files.filter(
                                            (file) =>
                                                file.workspace_column_id ===
                                                column.id,
                                        )"
                                        :key="file.id"
                                        :href="`/workspace/${workspace.id}/records/${record.id}/files/${file.id}/preview`"
                                        class="text-primary hover:underline"
                                    >
                                        {{ file.original_name }}
                                    </a>

                                    <span
                                        v-if="
                                            !record.files.some(
                                                (file) =>
                                                    file.workspace_column_id ===
                                                    column.id,
                                            )
                                        "
                                        class="text-muted-foreground"
                                    >
                                        No files
                                    </span>
                                </div>
                            </template>

                            <template v-else>
                                {{
                                    column.key === 'created_at'
                                        ? formatDateColumn(
                                              column,
                                              record.created_at,
                                          )
                                        : column.key === 'updated_at'
                                          ? formatDateColumn(
                                                column,
                                                record.updated_at,
                                            )
                                          : column.type === 'date'
                                            ? formatDateColumn(
                                                  column,
                                                  record.data?.[column.key] ==
                                                      null
                                                      ? null
                                                      : String(
                                                            record.data[
                                                                column.key
                                                            ],
                                                        ),
                                              )
                                            : column.type === 'number'
                                              ? formatColumnValue(
                                                    column,
                                                    record.data?.[
                                                        column.key
                                                    ] as
                                                        | string
                                                        | number
                                                        | null
                                                        | undefined,
                                                )
                                              : column.type === 'boolean'
                                                ? String(
                                                      record.data?.[column.key],
                                                  ) === 'true'
                                                    ? column.settings
                                                          ?.true_label || 'Yes'
                                                    : String(
                                                            record.data?.[
                                                                column.key
                                                            ],
                                                        ) === 'false'
                                                      ? column.settings
                                                            ?.false_label ||
                                                        'No'
                                                      : ''
                                                : (record.data?.[column.key] ??
                                                  '')
                                }}
                            </template>
                        </template>
                    </td>

                    <td
                        :class="[
                            'border-b p-2 whitespace-nowrap',
                            {
                                'border-r-2 border-r-primary':
                                    record.group_id !== null,
                            },
                        ]"
                    >
                        <template v-if="editingRecordId === record.id">
                            <button
                                type="button"
                                @click="saveRecord(record.id)"
                                title="Save"
                                aria-label="Save record"
                                class="rounded p-1.5 text-muted-foreground hover:bg-primary/10 hover:text-primary"
                            >
                                <Save class="size-4" />
                            </button>

                            <button
                                type="button"
                                @click="cancelEditing"
                                title="Cancel"
                                aria-label="Cancel editing"
                                class="ml-1 rounded p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                            >
                                <XSquare class="size-4" />
                            </button>
                        </template>

                        <template v-else>
                            <div class="relative inline-block" data-record-menu>
                                <button
                                    type="button"
                                    @click="toggleEditMenu(record.id, $event)"
                                    title="Edit Options"
                                    aria-label="Edit options"
                                    class="rounded p-1.5 text-muted-foreground hover:bg-primary/10 hover:text-primary"
                                >
                                    <Pencil class="size-4" />
                                </button>

                                <Teleport to="body">
                                    <div
                                        v-if="
                                            openEditMenuRecordId === record.id
                                        "
                                        data-record-menu
                                        class="fixed z-[100] flex gap-1 rounded-lg border bg-background p-1 shadow-lg"
                                        :style="{
                                            top: `${recordMenuPosition.top}px`,
                                            left: `${recordMenuPosition.left}px`,
                                        }"
                                    >
                                        <button
                                            type="button"
                                            @click="
                                                openEditMenuRecordId = null;
                                                startEditing(record);
                                            "
                                            title="Inline Edit"
                                            aria-label="Inline Edit"
                                            class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground"
                                        >
                                            <Table class="size-4" />
                                        </button>

                                        <button
                                            type="button"
                                            @click="
                                                openEditMenuRecordId = null;
                                                startPopupEditing(record);
                                            "
                                            title="Popup Edit"
                                            aria-label="Popup Edit"
                                            class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground"
                                        >
                                            <AppWindow class="size-4" />
                                        </button>
                                    </div>
                                </Teleport>
                            </div>

                            <div
                                v-if="workspace.qr_enabled"
                                class="relative ml-1 inline-block"
                                data-record-menu
                            >
                                <button
                                    type="button"
                                    @click="toggleQrMenu(record.id, $event)"
                                    title="QR Options"
                                    aria-label="QR options"
                                    class="rounded p-1.5 text-muted-foreground hover:bg-primary/10 hover:text-primary"
                                >
                                    <QrCode class="size-4" />
                                </button>

                                <Teleport to="body">
                                    <div
                                        v-if="openQrMenuRecordId === record.id"
                                        data-record-menu
                                        class="fixed z-[100] flex gap-1 rounded-lg border bg-background p-1 shadow-lg"
                                        :style="{
                                            top: `${recordMenuPosition.top}px`,
                                            left: `${recordMenuPosition.left}px`,
                                        }"
                                    >
                                        <a
                                            :href="`/workspace/${workspace.id}/records/${record.id}/qr`"
                                            target="_blank"
                                            title="View QR"
                                            aria-label="View QR"
                                            class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground"
                                            @click="openQrMenuRecordId = null"
                                        >
                                            <Eye class="size-4" />
                                        </a>

                                        <button
                                            type="button"
                                            @click="
                                                openQrMenuRecordId = null;
                                                startQrScan(record);
                                            "
                                            title="Scan"
                                            aria-label="Scan"
                                            class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground"
                                        >
                                            <ScanQrCode class="size-4" />
                                        </button>
                                    </div>
                                </Teleport>
                            </div>

                            <button
                                type="button"
                                @click="openRecordHistory(record.id)"
                                title="History"
                                aria-label="Record history"
                                class="ml-1 rounded p-1.5 text-muted-foreground hover:bg-primary/10 hover:text-primary"
                            >
                                <History class="size-4" />
                            </button>

                            <button
                                type="button"
                                @click="deleteRecord(record.id)"
                                title="Delete"
                                aria-label="Delete record"
                                class="ml-1 rounded p-1.5 text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </template>
                    </td>
                </tr>
                <tr v-if="records.data.length === 0">
                    <td
                        :colspan="
                            Math.max(
                                workspace.columns.filter((c) => c.is_visible)
                                    .length,
                                1,
                            )
                        "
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
            preserve-state
            v-html="link.label"
            class="rounded border px-3 py-1 text-sm"
            :class="{
                'bg-primary text-primary-foreground': link.active,
                'pointer-events-none opacity-40': !link.url,
            }"
        />
    </div>

    <!-- Create Record Dialog -->
    <div
        v-if="showCreateRecord"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="w-full max-w-lg rounded-xl border bg-background p-6 shadow-xl"
        >
            <h2 class="mb-4 text-lg font-semibold">Create New Record</h2>

            <form @submit.prevent="createRecord" class="space-y-4">
                <div
                    v-for="column in workspace.columns.filter(
                        (c) =>
                            !c.is_system &&
                            c.type !== 'file' &&
                            !(
                                c.is_unique &&
                                workspace.identifier_type !== 'manual'
                            ),
                    )"
                    :key="column.id"
                    class="space-y-1"
                >
                    <label class="text-sm font-medium">
                        {{ column.label }}
                        <span v-if="column.is_required" class="text-destructive"
                            >*</span
                        >
                    </label>

                    <select
                        v-if="column.type === 'boolean'"
                        v-model="newRecordData[column.key]"
                        class="w-full rounded-md border bg-background px-3 py-2"
                    >
                        <option value="">Select value</option>
                        <option value="true">
                            {{ column.settings?.true_label || 'Yes' }}
                        </option>
                        <option value="false">
                            {{ column.settings?.false_label || 'No' }}
                        </option>
                    </select>

                    <input
                        v-else
                        v-model="newRecordData[column.key]"
                        :type="
                            column.type === 'number'
                                ? 'number'
                                : column.type === 'date'
                                  ? 'date'
                                  : 'text'
                        "
                        :required="column.is_required"
                        class="w-full rounded-md border bg-background px-3 py-2"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-3">
                    <button
                        type="button"
                        class="rounded-md border px-4 py-2"
                        @click="showCreateRecord = false"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        :disabled="creatingRecord"
                        class="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ creatingRecord ? 'Creating...' : 'Create Record' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- Popup Edit Dialog -->
    <div
        v-if="popupEditRecordId !== null"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-xl border bg-background p-6 shadow-xl"
        >
            <h2 class="mb-4 text-lg font-semibold">Edit Record</h2>

            <form
                @submit.prevent="saveRecord(popupEditRecordId!)"
                class="space-y-4"
            >
                <div
                    v-for="column in workspace.columns.filter(
                        (c) => !c.is_system && c.type !== 'file',
                    )"
                    :key="column.id"
                    class="space-y-1"
                >
                    <label class="text-sm font-medium">
                        {{ column.label }}
                        <span v-if="column.is_required" class="text-destructive"
                            >*</span
                        >
                    </label>

                    <input
                        v-if="column.is_unique"
                        :value="editData[column.key]"
                        readonly
                        class="w-full rounded-md border bg-muted px-3 py-2"
                    />

                    <select
                        v-else-if="column.type === 'boolean'"
                        v-model="editData[column.key]"
                        :required="column.is_required"
                        class="w-full rounded-md border bg-background px-3 py-2"
                    >
                        <option value="">Select value</option>
                        <option value="true">
                            {{ column.settings?.true_label || 'Yes' }}
                        </option>
                        <option value="false">
                            {{ column.settings?.false_label || 'No' }}
                        </option>
                    </select>

                    <input
                        v-else
                        v-model="editData[column.key]"
                        :type="
                            column.type === 'number'
                                ? 'number'
                                : column.type === 'date'
                                  ? 'date'
                                  : 'text'
                        "
                        :required="column.is_required"
                        class="w-full rounded-md border bg-background px-3 py-2"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-3">
                    <button
                        type="button"
                        class="rounded-md border px-4 py-2"
                        @click="
                            popupEditRecordId = null;
                            editData = {};
                        "
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="rounded-md bg-primary px-4 py-2 text-primary-foreground"
                    >
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- QR Scanner Dialog -->
    <div
        v-if="showQrScanner"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="w-full max-w-md rounded-xl border bg-background p-6 shadow-xl"
        >
            <h2 class="mb-4 text-lg font-semibold">Verify Property</h2>

            <p class="mb-4 text-sm text-muted-foreground">
                Scanning record #{{ scanningRecord?.id }}
            </p>

            <QrScanner
                @scanned="handleQrScanned"
                @close="showQrScanner = false"
            />
        </div>
    </div>

    <!-- Verification Result -->
    <div
        v-if="qrResult"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="w-full max-w-sm rounded-xl border bg-background p-6 text-center shadow-xl"
        >
            <h2
                class="mb-3 text-xl font-semibold"
                :class="
                    qrResult === 'success'
                        ? 'text-green-600'
                        : 'text-destructive'
                "
            >
                {{
                    qrResult === 'success'
                        ? 'Verification Successful'
                        : 'Verification Failed'
                }}
            </h2>

            <p class="mb-5 text-sm text-muted-foreground">
                {{
                    qrResult === 'success'
                        ? 'The scanned QR code matches this property.'
                        : 'The scanned QR code does not match this property.'
                }}
            </p>

            <button
                type="button"
                class="rounded-md border px-4 py-2 text-sm"
                @click="
                    qrResult = null;
                    scanningRecord = null;
                "
            >
                Close
            </button>
        </div>
    </div>

    <template v-if="columnForm.type === 'file'">
        <div class="flex flex-wrap items-center gap-3">
            <label class="flex items-center gap-2">
                <input
                    v-model="columnForm.settings.accepted_types"
                    type="checkbox"
                    value="pdf"
                />
                PDF
            </label>

            <label class="flex items-center gap-2">
                <input
                    v-model="columnForm.settings.accepted_types"
                    type="checkbox"
                    value="jpg"
                />
                JPG
            </label>

            <label class="flex items-center gap-2">
                <input
                    v-model="columnForm.settings.accepted_types"
                    type="checkbox"
                    value="jpeg"
                />
                JPEG
            </label>

            <label class="flex items-center gap-2">
                <input
                    v-model="columnForm.settings.accepted_types"
                    type="checkbox"
                    value="png"
                />
                PNG
            </label>
        </div>

        <input
            v-model.number="columnForm.settings.max_size"
            type="number"
            min="1"
            max="50"
            placeholder="Max size (MB)"
            class="w-32 rounded-md border bg-background px-3 py-2"
        />
    </template>

    <!-- Record History Dialog -->
    <div
        v-if="showRecordHistory"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="max-h-[85vh] w-full max-w-2xl overflow-y-auto rounded-xl border bg-background p-6 shadow-xl"
        >
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold">Record History</h2>
                    <p class="text-sm text-muted-foreground">
                        Record #{{ historyRecordId }}
                    </p>
                </div>

                <button
                    type="button"
                    class="rounded-md border px-3 py-1.5 text-sm"
                    @click="showRecordHistory = false"
                >
                    Close
                </button>
            </div>

            <div
                v-if="historyLoading"
                class="py-8 text-center text-muted-foreground"
            >
                Loading history...
            </div>

            <div
                v-else-if="historyError"
                class="py-8 text-center text-destructive"
            >
                {{ historyError }}
            </div>

            <div
                v-else-if="recordVersions.length === 0"
                class="py-8 text-center text-muted-foreground"
            >
                No version history available.
            </div>

            <div v-else class="space-y-4">
                <div
                    v-for="version in recordVersions"
                    :key="version.id"
                    class="rounded-lg border p-4"
                >
                    <div
                        class="mb-3 flex flex-wrap items-center justify-between gap-2"
                    >
                        <span class="font-semibold">
                            Version {{ version.version_number }}
                        </span>

                        <span class="text-xs text-muted-foreground">
                            {{ new Date(version.created_at).toLocaleString() }}
                        </span>
                    </div>

                    <p class="mb-3 text-xs text-muted-foreground">
                        Changed by {{ version.user }}
                    </p>

                    <div class="space-y-2">
                        <div
                            v-for="(value, key) in version.data"
                            :key="key"
                            class="grid grid-cols-2 gap-3 border-t pt-2 text-sm"
                        >
                            <span class="font-medium text-muted-foreground">
                                {{ key }}
                            </span>
                            <span class="break-words">
                                {{ value || '—' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
