<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch, onMounted, onBeforeUnmount } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage<{
    workspaces: { id: number; name: string }[];
    workspace?: { id: number; name: string };
    filters?: { search?: string | null };
}>();

const search = ref(page.props.filters?.search ?? '');
const showResults = ref(false);
const showActions = ref(false);
const actionsMenu = ref<HTMLElement | null>(null);
const isDashboard = computed(() => page.component === 'Dashboard');
const isWorkspacesPage = computed(() => page.component === 'Workspaces/Index');
const currentWorkspace = computed(() => page.props.workspace);

const showSearch = computed(
    () =>
        isDashboard.value || isWorkspacesPage.value || !!currentWorkspace.value,
);

const filteredWorkspaces = computed(() => {
    const query = search.value.trim().toLowerCase();

    if (!query) return [];

    return (page.props.workspaces ?? []).filter((workspace) =>
        workspace.name.toLowerCase().includes(query),
    );
});

watch(
    () => page.url,
    () => {
        search.value = page.props.filters?.search ?? '';
        showResults.value = false;
        showActions.value = false;
    },
);

function submitSearch() {
    showResults.value = false;

    if (currentWorkspace.value) {
        router.get(
            `/workspace/${currentWorkspace.value.id}`,
            {
                search: search.value,
                sort:
                    new URLSearchParams(window.location.search).get('sort') ??
                    'created_at',
                direction:
                    new URLSearchParams(window.location.search).get(
                        'direction',
                    ) ?? 'desc',
            },
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    }
}

function manageColumns() {
    window.dispatchEvent(new CustomEvent('workspace:manage-columns'));
    showActions.value = false;
}

function openWorkspaceDashboard() {
    router.visit(`/workspace/${currentWorkspace.value?.id}/dashboard`);
    showActions.value = false;
}

function uploadCsv() {
    window.dispatchEvent(new CustomEvent('workspace:upload-csv'));
    showActions.value = false;
}
function handleOutsideClick(event: PointerEvent) {
    if (
        actionsMenu.value &&
        !actionsMenu.value.contains(event.target as Node)
    ) {
        showActions.value = false;
    }
}

function handleEscape(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        showActions.value = false;
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', handleOutsideClick);
    document.addEventListener('keydown', handleEscape);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', handleOutsideClick);
    document.removeEventListener('keydown', handleEscape);
});
</script>

<template>
    <header
        class="sticky top-0 z-40 flex h-16 shrink-0 items-center gap-3 border-b border-sidebar-border/70 bg-background px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1" />

            <span
                v-if="currentWorkspace || isWorkspacesPage"
                class="truncate text-sm font-medium"
            >
                {{ currentWorkspace?.name ?? 'Workspaces' }}
            </span>

            <span v-else-if="isDashboard" class="text-sm font-medium">
                Dashboard
            </span>

            <Breadcrumbs
                v-else-if="breadcrumbs.length > 0"
                :breadcrumbs="breadcrumbs"
            />
        </div>

        <div v-if="showSearch" class="relative ml-auto w-40 sm:w-64">
            <input
                v-model="search"
                type="search"
                :placeholder="
                    currentWorkspace
                        ? 'Search records...'
                        : 'Search workspaces...'
                "
                class="h-9 w-full rounded-md border bg-background px-3 text-sm outline-none focus:ring-2 focus:ring-ring"
                @focus="showResults = true"
                @input="showResults = true"
                @keyup.enter="submitSearch"
                @keyup.esc="showResults = false"
            />

            <div
                v-if="isDashboard && showResults && search.trim()"
                class="absolute right-0 z-50 mt-2 max-h-64 w-full overflow-y-auto rounded-md border bg-background p-1 shadow-lg"
            >
                <Link
                    v-for="workspace in filteredWorkspaces"
                    :key="workspace.id"
                    :href="`/workspace/${workspace.id}`"
                    class="block rounded-md px-3 py-2 text-sm hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                >
                    {{ workspace.name }}
                </Link>

                <p
                    v-if="filteredWorkspaces.length === 0"
                    class="px-3 py-2 text-sm text-muted-foreground"
                >
                    No workspaces found.
                </p>
            </div>
        </div>

        <div v-if="currentWorkspace" ref="actionsMenu" class="relative">
            <button
                type="button"
                class="flex h-9 items-center gap-2 rounded-md px-3 text-sm transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                @click="showActions = !showActions"
            >
                Actions
                <span class="text-xs">▾</span>
            </button>

            <div
                v-if="showActions"
                class="absolute right-0 z-50 mt-2 w-48 rounded-md border bg-background p-1 shadow-lg"
            >
                <button
                    type="button"
                    class="w-full rounded-md px-3 py-2 text-left text-sm hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                    @click="openWorkspaceDashboard"
                >
                    Dashboard
                </button>
                <button
                    type="button"
                    class="w-full rounded-md px-3 py-2 text-left text-sm hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                    @click="manageColumns"
                >
                    Manage Columns
                </button>

                <a
                    :href="`/workspace/${currentWorkspace.id}/export`"
                    class="block rounded-md px-3 py-2 text-sm hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                >
                    Export CSV
                </a>

                <a
                    :href="`/workspace/${currentWorkspace.id}/template`"
                    class="block rounded-md px-3 py-2 text-sm hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                >
                    Download Template
                </a>

                <button
                    type="button"
                    class="w-full rounded-md px-3 py-2 text-left text-sm hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                    @click="uploadCsv"
                >
                    Upload CSV
                </button>
            </div>
        </div>
    </header>
</template>
