<script setup>
import { computed } from 'vue';

const props = defineProps({
    state: { type: String, default: 'connecting' },
});

const META = {
    live: { label: 'Realtime aktif', cls: 'conn--live', hint: 'Terhubung ke server realtime.' },
    connecting: { label: 'Menyambung...', cls: 'conn--wait', hint: 'Sedang menyambung ke server realtime.' },
    offline: { label: 'Mode cadangan', cls: 'conn--off', hint: 'Realtime terputus. Data tetap diperbarui berkala.' },
};

const meta = computed(() => META[props.state] ?? META.connecting);
</script>

<template>
    <span class="conn" :class="meta.cls" :title="meta.hint" role="status">
        <i class="conn__dot" aria-hidden="true"></i>{{ meta.label }}
    </span>
</template>