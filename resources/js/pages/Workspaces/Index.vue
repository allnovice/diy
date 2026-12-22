<script setup lang="ts">
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    Plus,
    FolderGit2,
    Pencil,
    QrCode,
    LayoutDashboard,
    Trash2,
} from '@lucide/vue';

interface WorkspaceColumn {
    id: number;
    label: string;
    key: string;
    type: string;
    is_system: boolean;
    is_unique: boolean;
    is_required: boolean;
}

interface Workspace {
    id: number;
    name: string;
    description: string | null;
    records_count: number;
    qr_enabled: boolean;
    columns: WorkspaceColumn[];
    qr_settings: {
        success_actions: Array<{
            column_key: string;
            operation: string;
            value?: string | number | boolean;
        }>;
    } | null;
}

const props = defineProps<{
    workspaces: Workspace[];
}>();

const showEdit = ref(false);

const form = useForm({
    id: 0,
    name: '',
    description: '',
    qr_enabled: false,
    qr_settings: {
        success_actions: [] as Array<{
            column_key: string;
            operation: string;
            value?: string | number | boolean;
        }>,
    },
});

const editingWorkspace = ref<Workspace | null>(null);
function openEdit(workspace: Workspace) {
    editingWorkspace.value = workspace;
    form.id = workspace.id;
    form.name = workspace.name;
    form.description = workspace.description ?? '';
    form.qr_enabled = workspace.qr_enabled;
    form.qr_settings = workspace.qr_settings ?? {
        success_actions: [],
    };
    form.clearErrors();
    showEdit.value = true;
}

function saveWorkspace() {
    form.patch(`/workspace/${form.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showEdit.value = false;
        },
    });
}
function deleteWorkspace(workspace: Workspace) {
    if (
        !confirm(
            `Delete "${workspace.name}"?\n\nThis will permanently delete all records, columns, groups, and attachments in this workspace.`,
        )
    ) {
        return;
    }

    router.delete(`/workspace/${workspace.id}`, {
        preserveScroll: true,
    });
}
function availableOperations(type: string) {
    switch (type) {
        case 'text':
        case 'number':
            return [
                { value: 'set_value', label: 'Set Value' },
                { value: 'clear_value', label: 'Clear Value' },
            ];

        case 'date':
            return [
                { value: 'current_date', label: 'Current Date' },
                { value: 'clear_value', label: 'Clear Value' },
            ];

        case 'boolean':
            return [
                { value: 'set_true', label: 'Set True' },
                { value: 'set_false', label: 'Set False' },
            ];

        default:
            return [];
    }
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold">Workspaces</h1>
                <p class="text-sm text-muted-foreground">
                    Manage your workspaces and their records.
                </p>
            </div>

            <Link
                href="/workspace/create"
                class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
            >
                <Plus class="size-4" />
                Create Workspace
            </Link>
        </div>

        <div
            v-if="workspaces.length"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <div
                v-for="workspace in props.workspaces"
                :key="workspace.id"
                class="rounded-xl border p-5 transition-colors hover:bg-muted/50"
            >
                <Link :href="`/workspace/${workspace.id}`" class="block">
                    <div class="mb-3 flex items-center gap-3">
                        <FolderGit2 class="size-5 text-muted-foreground" />
                        <h2 class="font-semibold">{{ workspace.name }}</h2>

                        <span
                            v-if="workspace.qr_enabled"
                            title="QR Enabled"
                            class="inline-flex items-center rounded-md border p-1 text-muted-foreground"
                        >
                            <QrCode class="size-4" />
                        </span>
                    </div>

                    <p class="mb-4 min-h-10 text-sm text-muted-foreground">
                        {{
                            workspace.description || 'No description provided.'
                        }}
                    </p>

                    <p class="text-xs text-muted-foreground">
                        {{ workspace.records_count }} records
                    </p>
                </Link>

                <div class="mt-4 border-t pt-3">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                        @click="openEdit(workspace)"
                    >
                        <Pencil class="size-4" />
                        Edit Workspace
                    </button>
                    <button
                        type="button"
                        class="ml-4 inline-flex items-center gap-2 text-sm text-destructive hover:text-destructive/80"
                        @click="deleteWorkspace(workspace)"
                    >
                        <Trash2 class="size-4" />
                        Delete
                    </button>
                    <Link
                        :href="`/workspace/${workspace.id}/dashboard`"
                        class="ml-4 inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <LayoutDashboard class="size-4" />
                        Dashboard
                    </Link>
                </div>
            </div>
        </div>

        <div v-else class="rounded-xl border p-8 text-center">
            <p class="text-muted-foreground">No workspaces yet.</p>
            <Link
                href="/workspace/create"
                class="mt-3 inline-block text-sm text-primary hover:underline"
            >
                Create your first workspace
            </Link>
        </div>

        <!-- Edit Workspace Dialog -->
        <div
            v-if="showEdit"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="showEdit = false"
        >
            <div
                class="w-full max-w-md rounded-xl border bg-background p-6 shadow-xl"
            >
                <h2 class="mb-5 text-lg font-semibold">Edit Workspace</h2>

                <form @submit.prevent="saveWorkspace" class="space-y-4">
                    <div>
                        <label class="mb-2 block text-sm font-medium">
                            Workspace Name
                        </label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            maxlength="255"
                            class="w-full rounded-md border bg-background p-2 text-foreground"
                        />
                        <p
                            v-if="form.errors.name"
                            class="mt-1 text-sm text-red-500"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">
                            Description
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="w-full rounded-md border bg-background p-2 text-foreground"
                        />
                        <p
                            v-if="form.errors.description"
                            class="mt-1 text-sm text-red-500"
                        >
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div
                        class="flex items-center justify-between rounded-lg border p-4"
                    >
                        <div>
                            <p class="text-sm font-medium">Enable QR Codes</p>
                            <p class="text-xs text-muted-foreground">
                                Allow QR generation and scanning for records in
                                this workspace.
                            </p>
                        </div>

                        <input
                            v-model="form.qr_enabled"
                            type="checkbox"
                            class="size-5 cursor-pointer accent-primary"
                        />
                    </div>

                    <div
                        v-if="form.qr_enabled"
                        class="space-y-4 rounded-lg border p-4"
                    >
                        <div>
                            <h3 class="text-sm font-semibold">
                                Successful Scan Actions
                            </h3>
                            <p class="text-xs text-muted-foreground">
                                Choose what happens when a matching QR code is
                                scanned.
                            </p>
                        </div>

                        <div
                            v-for="(action, index) in form.qr_settings
                                .success_actions"
                            :key="index"
                            class="flex flex-wrap items-center gap-2"
                        >
                            <select
                                v-model="action.column_key"
                                @change="action.operation = ''"
                                class="rounded-md border bg-background px-3 py-2 text-sm"
                            >
                                <option value="">Select column</option>
                                <option
                                    v-for="column in editingWorkspace?.columns.filter(
                                        (column) =>
                                            !column.is_system &&
                                            !column.is_unique,
                                    )"
                                    :key="column.key"
                                    :value="column.key"
                                >
                                    {{ column.label }} ({{ column.type }})
                                </option>
                            </select>

                            <select
                                v-model="action.operation"
                                class="rounded-md border bg-background px-3 py-2 text-sm"
                            >
                                <option value="">Select operation</option>

                                <option
                                    v-for="operation in availableOperations(
                                        editingWorkspace?.columns.find(
                                            (column) =>
                                                column.key ===
                                                action.column_key,
                                        )?.type ?? '',
                                    )"
                                    :key="operation.value"
                                    :value="operation.value"
                                >
                                    {{ operation.label }}
                                </option>
                            </select>

                            <input
                                v-if="action.operation === 'set_value'"
                                v-model="action.value"
                                :type="
                                    editingWorkspace?.columns.find(
                                        (column) =>
                                            column.key === action.column_key,
                                    )?.type === 'number'
                                        ? 'number'
                                        : 'text'
                                "
                                placeholder="Enter value"
                                class="min-w-0 flex-1 rounded-md border bg-background px-3 py-2 text-sm"
                            />

                            <button
                                type="button"
                                class="rounded-md border px-3 py-2 text-sm text-destructive"
                                @click="
                                    form.qr_settings.success_actions.splice(
                                        index,
                                        1,
                                    )
                                "
                            >
                                Remove
                            </button>
                        </div>

                        <button
                            type="button"
                            class="rounded-md border px-3 py-2 text-sm"
                            @click="
                                form.qr_settings.success_actions.push({
                                    column_key: '',
                                    operation: '',
                                })
                            "
                        >
                            + Add Action
                        </button>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="rounded-md border px-4 py-2 text-sm"
                            @click="showEdit = false"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground disabled:opacity-50"
                        >
                            {{ form.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
