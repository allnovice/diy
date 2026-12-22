<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

const form = useForm({
    name: '',
    description: '',
    identifier_label: '',
    identifier_type: 'manual',
});

function submit() {
    form.post('/workspace');
}
</script>

<template>
    <Head title="Create Workspace" />

    <div class="mx-auto max-w-2xl space-y-6 p-6">
        <div>
            <h1 class="text-2xl font-semibold">Set up your Data Workspace</h1>
            <p class="mt-2 text-muted-foreground">
                Configure your workspace and its unique identifier.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <label class="mb-2 block text-sm font-medium">
                    Workspace Name
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    placeholder="e.g. Property Register"
                    class="w-full rounded-md border p-2"
                />
                <p v-if="form.errors.name" class="text-sm text-red-500">
                    {{ form.errors.name }}
                </p>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium">
                    Description (Optional)
                </label>
                <textarea
                    v-model="form.description"
                    placeholder="Describe what this workspace manages"
                    class="w-full rounded-md border p-2"
                    rows="3"
                />
                <p v-if="form.errors.description" class="text-sm text-red-500">
                    {{ form.errors.description }}
                </p>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium">
                    Unique Identifier Column
                </label>
                <input
                    v-model="form.identifier_label"
                    type="text"
                    placeholder="e.g. Asset Number"
                    class="w-full rounded-md border p-2"
                />
                <p class="mt-1 text-xs text-muted-foreground">
                    Every record must have a unique value in this column.
                </p>
                <p
                    v-if="form.errors.identifier_label"
                    class="text-sm text-red-500"
                >
                    {{ form.errors.identifier_label }}
                </p>
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium">
                    Unique ID Generation Method
                </label>

                <Select v-model="form.identifier_type">
                    <SelectTrigger class="w-full">
                        <SelectValue placeholder="Select generation method" />
                    </SelectTrigger>

                    <SelectContent>
                        <SelectItem value="manual">Manual</SelectItem>
                        <SelectItem value="sequential">Sequential</SelectItem>
                        <SelectItem value="prefix_sequential"
                            >Prefix + Sequential</SelectItem
                        >
                        <SelectItem value="date_sequential"
                            >Date + Sequential</SelectItem
                        >
                        <SelectItem value="prefix_date_sequential">
                            Prefix + Date + Sequence
                        </SelectItem>
                        <SelectItem value="random"
                            >Random Alphanumeric</SelectItem
                        >
                        <SelectItem value="uuid">UUID</SelectItem>
                        <SelectItem value="prefix_random"
                            >Prefix + Random</SelectItem
                        >
                    </SelectContent>
                </Select>

                <p class="mt-1 text-xs text-muted-foreground">
                    This setting can only be selected during workspace creation
                    and cannot be changed afterward.
                </p>

                <p
                    v-if="form.errors.identifier_type"
                    class="text-sm text-red-500"
                >
                    {{ form.errors.identifier_type }}
                </p>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="rounded-md bg-primary px-5 py-2 text-primary-foreground disabled:opacity-50"
            >
                {{ form.processing ? 'Creating...' : 'Create Workspace' }}
            </button>
        </form>
    </div>
</template>
