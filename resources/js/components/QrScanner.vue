<script setup lang="ts">
import { Html5Qrcode } from 'html5-qrcode';
import { onMounted, onUnmounted, ref } from 'vue';

const emit = defineEmits<{
    scanned: [value: string];
    close: [];
}>();

const scannerElementId = 'qr-scanner-reader';
const error = ref('');
let scanner: Html5Qrcode | null = null;

onMounted(async () => {
    try {
        scanner = new Html5Qrcode(scannerElementId);

        await scanner.start(
            { facingMode: 'environment' },
            {
                fps: 10,
                qrbox: { width: 250, height: 250 },
            },
            async (decodedText) => {
                if (!scanner) return;

                await scanner.stop();
                emit('scanned', decodedText);
            },
            () => {},
        );
    } catch (err) {
        error.value =
            'Unable to access the camera. Please allow camera permission and try again.';
    }
});

onUnmounted(async () => {
    if (scanner?.isScanning) {
        await scanner.stop();
    }

    scanner?.clear();
});
</script>

<template>
    <div class="space-y-4">
        <div
            id="qr-scanner-reader"
            class="w-full overflow-hidden rounded-lg"
        ></div>

        <p v-if="error" class="text-sm text-destructive">
            {{ error }}
        </p>

        <button
            type="button"
            class="w-full rounded-md border px-4 py-2 text-sm"
            @click="emit('close')"
        >
            Cancel Scan
        </button>
    </div>
</template>
