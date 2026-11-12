<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

const form = useForm({
    name: '',
    description: '',
    identifier_label: '',
});

function submit() {
    form.post('/workspace');
}
</script>

<template>
    <Head title="Create Workspace" />

    <AppLayout>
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
                    <p v-if="form.errors.identifier_label" class="text-sm text-red-500">
                        {{ form.errors.identifier_label }}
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
    </AppLayout>
</template>
