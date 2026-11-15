<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PlaceholderPattern from '@/components/PlaceholderPattern.vue';
import { dashboard } from '@/routes';

interface DashboardStats {
    total_workspaces: number;
    total_records: number;
    qr_enabled: number;
    recent_records: number;
}

defineProps<{
    stats: DashboardStats;
}>();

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

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border p-5">
                <p class="text-sm text-muted-foreground">Workspaces</p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ stats.total_workspaces }}
                </p>
            </div>

            <div class="rounded-xl border p-5">
                <p class="text-sm text-muted-foreground">Total Records</p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ stats.total_records }}
                </p>
            </div>

            <div class="rounded-xl border p-5">
                <p class="text-sm text-muted-foreground">QR Enabled</p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ stats.qr_enabled }}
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
    </div>
</template>
