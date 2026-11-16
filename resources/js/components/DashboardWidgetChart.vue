<script setup lang="ts">
import { computed } from 'vue';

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

const chartData = computed(() => ({
    labels: props.data.map((item) => item.label),
    datasets: [
        {
            label: 'Records',
            data: props.data.map((item) => item.value),
            borderWidth: 1,
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        tooltip: {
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
};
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

        <Line
            v-else
            :data="chartData"
            :options="chartOptions"
        />
    </div>
</template>
