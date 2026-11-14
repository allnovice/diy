<script setup lang="ts">
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Plus, FolderGit2, Pencil, QrCode } from '@lucide/vue';

interface Workspace {
    id: number;
    name: string;
    description: string | null;
    records_count: number;
    qr_enabled: boolean;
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
});

function openEdit(workspace: Workspace) {
    form.id = workspace.id;
    form.name = workspace.name;
    form.description = workspace.description ?? '';
    form.clearErrors();
    showEdit.value = true;
    form.qr_enabled = workspace.qr_enabled;
}

function saveWorkspace() {
    form.patch(`/workspace/${form.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showEdit.value = false;
        },
    });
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
                        {{ workspace.description || 'No description provided.' }}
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
            <div class="w-full max-w-md rounded-xl border bg-background p-6 shadow-xl">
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
                        <p v-if="form.errors.name" class="mt-1 text-sm text-red-500">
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
                        <p v-if="form.errors.description" class="mt-1 text-sm text-red-500">
                            {{ form.errors.description }}
                        </p>
                    </div>

<div class="flex items-center justify-between rounded-lg border p-4">
    <div>
        <p class="text-sm font-medium">Enable QR Codes</p>
        <p class="text-xs text-muted-foreground">
            Allow QR generation and scanning for records in this workspace.
        </p>
    </div>

    <input
        v-model="form.qr_enabled"
        type="checkbox"
        class="size-5 cursor-pointer accent-primary"
    />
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
