<script setup>
import { useToastStore } from '@/stores/toast';

const props = defineProps({
    code: { type: String, required: true },
});

const toast = useToastStore();

async function copy() {
    try {
        await navigator.clipboard.writeText(props.code);
        toast.success('Kode room disalin.');
    } catch {
        toast.warning(`Salin manual: ${props.code}`);
    }
}
</script>

<template>
    <div class="code-badge">
        <span class="code-badge__code" aria-label="Kode room">{{ code }}</span>
        <button type="button" class="btn btn--outline btn--sm" @click="copy">Salin kode</button>
    </div>
</template>