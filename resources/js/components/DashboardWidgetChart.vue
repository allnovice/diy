<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';

import {
    Chart as ChartJS,
    ArcElement,
    Tooltip,
    Legend,
    CategoryScale,
    LinearScale,
    BarElement,
    LineElement,
    PointElement,
} from 'chart.js';

import { Pie, Bar, Line } from 'vue-chartjs';

ChartJS.register(
    ArcElement,
    Tooltip,
    Legend,
    CategoryScale,
    LinearScale,
    BarElement,
    LineElement,
    PointElement,
);

interface ChartItem {
    label: string;
    value: number;
    percentage?: number;
}

const props = defineProps<{
    chartType: 'pie' | 'bar' | 'line';
    data: ChartItem[];
}>();

const isDark = ref(false);

let themeObserver: MutationObserver | undefined;

function updateTheme() {
    isDark.value = document.documentElement.classList.contains('dark');
}

onMounted(() => {
    updateTheme();

    themeObserver = new MutationObserver(updateTheme);

    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
});

onUnmounted(() => {
    themeObserver?.disconnect();
});

const textColor = computed(() => (isDark.value ? '#e5e7eb' : '#374151'));

const gridColor = computed(() =>
    isDark.value ? 'rgba(255,255,255,0.12)' : 'rgba(0,0,0,0.10)',
);

const chartData = computed(() => ({
    labels: props.data.map((item) => item.label),
    datasets: [
        {
            label: 'Records',
            data: props.data.map((item) => item.value),
            borderWidth: 1,
            borderColor: isDark.value ? '#93c5fd' : '#2563eb',
            backgroundColor:
                props.chartType === 'line'
                    ? 'rgba(59,130,246,0.15)'
                    : 'rgba(59,130,246,0.65)',
            tension: 0.3,
        },
    ],
}));

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    color: textColor.value,

    plugins: {
        legend: {
            labels: {
                color: textColor.value,
            },
        },

        tooltip: {
            titleColor: '#ffffff',
            bodyColor: '#ffffff',
            backgroundColor: '#1f2937',

            callbacks: {
                label(context: any) {
                    const item = props.data[context.dataIndex];

                    if (item.percentage !== undefined) {
                        return `${item.label}: ${item.value} (${item.percentage}%)`;
                    }

                    return `${item.label}: ${item.value}`;
                },
            },
        },
    },

    scales:
        props.chartType === 'pie'
            ? undefined
            : {
                  x: {
                      ticks: {
                          color: textColor.value,
                      },
                      grid: {
                          color: gridColor.value,
                      },
                  },
                  y: {
                      ticks: {
                          color: textColor.value,
                      },
                      grid: {
                          color: gridColor.value,
                      },
                  },
              },
}));
</script>

<template>
    <div class="relative h-64 w-full">
        <Pie
            v-if="chartType === 'pie'"
            :data="chartData"
            :options="chartOptions"
        />

        <Bar
            v-else-if="chartType === 'bar'"
            :data="chartData"
            :options="chartOptions"
        />

        <Line v-else :data="chartData" :options="chartOptions" />
    </div>
</template>
