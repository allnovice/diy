<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { EditorView, keymap, lineNumbers } from '@codemirror/view';
import { EditorState } from '@codemirror/state';
import { sql } from '@codemirror/lang-sql';
import { oneDark } from '@codemirror/theme-one-dark';
import { defaultKeymap } from '@codemirror/commands';

const editorElement = ref<HTMLDivElement | null>(null);
const query = ref(`-- View your workspaces
SELECT * FROM workspaces;

-- Select specific columns
-- SELECT id, name FROM workspaces ORDER BY name;
`);

let editor: EditorView | null = null;

const running = ref(false);
const results = ref<Record<string, unknown>[]>([]);
const resultColumns = ref<string[]>([]);
const queryError = ref('');
const rowCount = ref<number | null>(null);

async function runQuery() {
    running.value = true;
    queryError.value = '';
    results.value = [];
    resultColumns.value = [];
    rowCount.value = null;

    try {
        const response = await fetch('/sql-console/execute', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                query: query.value,
            }),
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(
                data.message || data.errors?.query || 'Query execution failed.',
            );
        }

        resultColumns.value = data.columns;
        results.value = data.rows;
        rowCount.value = data.row_count;
    } catch (error) {
        queryError.value =
            error instanceof Error ? error.message : 'Query execution failed.';
    } finally {
        running.value = false;
    }
}

onMounted(() => {
    if (!editorElement.value) return;

    editor = new EditorView({
        state: EditorState.create({
            doc: query.value,
            extensions: [
                lineNumbers(),
                keymap.of(defaultKeymap),
                sql(),
                oneDark,
                EditorView.updateListener.of((update) => {
                    if (update.docChanged) {
                        query.value = update.state.doc.toString();
                    }
                }),
                EditorView.theme({
                    '&': {
                        minHeight: '320px',
                        fontSize: '14px',
                    },
                    '.cm-scroller': {
                        overflow: 'auto',
                        fontFamily: 'monospace',
                    },
                }),
            ],
        }),
        parent: editorElement.value,
    });
});

onBeforeUnmount(() => {
    editor?.destroy();
    editor = null;
});

function insertExample(example: string) {
    if (!editor) return;

    const position = editor.state.selection.main.head;

    editor.dispatch({
        changes: {
            from: position,
            insert: example,
        },
        selection: {
            anchor: position + example.length,
        },
    });

    editor.focus();
}

function clearQuery() {
    if (!editor) return;

    editor.dispatch({
        changes: {
            from: 0,
            to: editor.state.doc.length,
            insert: '',
        },
    });

    editor.focus();
}
</script>

<template>
    <Head title="SQL Console" />

    <div class="space-y-6 p-6">
        <div>
            <h1 class="text-2xl font-semibold">SQL Console</h1>
            <p class="text-sm text-muted-foreground">
                Explore your workspace data and build custom reports.
            </p>
        </div>

        <div class="overflow-hidden rounded-xl border">
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-b p-3"
            >
                <div class="flex items-center gap-2">
                    <span class="text-sm font-medium">MySQL</span>
                    <span class="rounded bg-muted px-2 py-1 text-xs">
                        SQL Editor
                    </span>
                </div>

                <div class="flex gap-2">
                    <button
                        type="button"
                        class="rounded-md border px-3 py-1.5 text-sm hover:bg-muted"
                        @click="clearQuery"
                    >
                        Clear
                    </button>

                    <button
                        type="button"
                        class="rounded-md bg-primary px-4 py-1.5 text-sm text-primary-foreground disabled:opacity-50"
                        :disabled="running"
                        @click="runQuery"
                    >
                        {{ running ? 'Running...' : 'Run Query' }}
                    </button>
                </div>
            </div>

            <div ref="editorElement" class="min-w-0" />

            <div class="border-t p-3">
                <p class="text-xs text-muted-foreground">
                    SQL execution will be enabled after the secure backend query
                    service is implemented.
                </p>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border">
            <div class="border-b p-3">
                <h2 class="font-medium">Query Results</h2>
            </div>

            <div v-if="running" class="p-4 text-sm text-muted-foreground">
                Executing query...
            </div>

            <div v-else-if="queryError" class="p-4 text-sm text-destructive">
                {{ queryError }}
            </div>

            <div v-else-if="rowCount !== null">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted">
                            <tr>
                                <th
                                    v-for="column in resultColumns"
                                    :key="column"
                                    class="px-4 py-3 text-left font-medium whitespace-nowrap"
                                >
                                    {{ column }}
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="(row, index) in results"
                                :key="index"
                                class="border-t"
                            >
                                <td
                                    v-for="column in resultColumns"
                                    :key="column"
                                    class="px-4 py-3 whitespace-nowrap"
                                >
                                    {{ row[column] ?? 'NULL' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="border-t p-3 text-xs text-muted-foreground">
                    {{ rowCount }} row(s) returned
                </div>
            </div>

            <div v-else class="p-4 text-sm text-muted-foreground">
                Run a query to see results here.
            </div>
        </div>

        <div class="space-y-3 rounded-xl border p-4">
            <h2 class="font-medium">SQL Examples</h2>

            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rounded-md border px-3 py-2 text-sm hover:bg-muted"
                    @click="insertExample('SHOW TABLES;')"
                >
                    Show Tables
                </button>

                <button
                    type="button"
                    class="rounded-md border px-3 py-2 text-sm hover:bg-muted"
                    @click="insertExample('\nDESCRIBE records;')"
                >
                    Describe Records
                </button>

                <button
                    type="button"
                    class="rounded-md border px-3 py-2 text-sm hover:bg-muted"
                    @click="
                        insertExample(
                            '\nSELECT * FROM workspaces ORDER BY name;',
                        )
                    "
                >
                    Preview Records
                </button>

                <button
                    type="button"
                    class="rounded-md border px-3 py-2 text-sm hover:bg-muted"
                    @click="
                        insertExample(
                            '\nSELECT * FROM workspace_columns ORDER BY workspace_id, label;',
                        )
                    "
                >
                    View Custom Columns
                </button>
            </div>
        </div>
    </div>
</template>
