<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { LayoutGrid, Plus } from '@lucide/vue';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const page = usePage<{
    workspaces: { id: number; name: string }[];
}>();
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
        <SidebarGroupLabel>Workspaces</SidebarGroupLabel>

        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl('/workspace/create')"
                >
                    <Link href="/workspace/create">
                        <Plus />
                        <span>Create Workspace</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
<SidebarMenuItem
    v-for="workspace in page.props.workspaces"
    :key="workspace.id"
>
    <SidebarMenuButton as-child>
        <Link :href="`/workspace/${workspace.id}`">
            <LayoutGrid />
            <span>{{ workspace.name }}</span>
        </Link>
    </SidebarMenuButton>
</SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
