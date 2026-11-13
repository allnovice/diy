<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus, FolderGit2 } from '@lucide/vue';

interface Workspace {
    id: number;
    name: string;
    description: string | null;
    records_count: number;
}

defineProps<{
    workspaces: Workspace[];
}>();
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
            <Link
                v-for="workspace in workspaces"
                :key="workspace.id"
                :href="`/workspace/${workspace.id}`"
                class="rounded-xl border p-5 transition-colors hover:bg-muted/50"
            >
                <div class="mb-3 flex items-center gap-3">
                    <FolderGit2 class="size-5 text-muted-foreground" />
                    <h2 class="font-semibold">{{ workspace.name }}</h2>
                </div>

                <p class="mb-4 min-h-10 text-sm text-muted-foreground">
                    {{ workspace.description || 'No description provided.' }}
                </p>

                <p class="text-xs text-muted-foreground">
                    {{ workspace.records_count }} records
                </p>
            </Link>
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
    </div>
</template>
