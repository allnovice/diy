<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { LayoutGrid } from '@lucide/vue';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>Platform</SidebarGroupLabel>

        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl('/dashboard')"
                >
                    <Link href="/dashboard">
                        <LayoutGrid />
                        <span>Dashboard</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>

    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel class="sr-only">Workspaces</SidebarGroupLabel>

        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl('/workspaces')"
                >
                    <Link href="/workspaces">
                        <LayoutGrid />
                        <span>Workspaces</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
