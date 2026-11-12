<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage<{
    workspaces: { id: number; name: string }[];
    workspace?: { id: number; name: string };
    filters?: { search?: string | null };
}>();

const search = ref(page.props.filters?.search ?? '');
const showResults = ref(false);

const isDashboard = computed(() => page.component === 'Dashboard');
const currentWorkspace = computed(() => page.props.workspace);
const showSearch = computed(
    () => isDashboard.value || !!currentWorkspace.value,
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
    },
);

function submitSearch() {
    showResults.value = false;

    if (currentWorkspace.value) {
        router.get(
            `/workspace/${currentWorkspace.value.id}`,
            {
                search: search.value,
                sort: new URLSearchParams(window.location.search).get('sort') ?? 'created_at',
                direction: new URLSearchParams(window.location.search).get('direction') ?? 'desc',
            },
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    }
}
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <Breadcrumbs
                v-if="breadcrumbs.length > 0"
                :breadcrumbs="breadcrumbs"
            />
        </div>

        <div v-if="showSearch" class="relative ml-auto w-40 sm:w-64">
            <input
                v-model="search"
                type="search"
                :placeholder="currentWorkspace ? 'Search records...' : 'Search workspaces...'"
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
                    class="block rounded px-3 py-2 text-sm hover:bg-muted"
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
    </header>
</template>
