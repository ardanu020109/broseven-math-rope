<script setup>
import { computed } from 'vue';

const props = defineProps({
    meta: { type: Object, default: null },
});

const emit = defineEmits(['change']);

const current = computed(() => props.meta?.current_page ?? 1);
const last = computed(() => props.meta?.last_page ?? 1);
</script>

<template>
    <nav v-if="meta && meta.total > 0" class="pagination" aria-label="Paginasi">
        <p class="pagination__info">Menampilkan {{ meta.from }}-{{ meta.to }} dari {{ meta.total }} data</p>

        <div class="pagination__controls">
            <button type="button" class="btn btn--outline btn--sm" :disabled="current <= 1" @click="emit('change', current - 1)">
                Sebelumnya
            </button>
            <span class="pagination__page">{{ current }} / {{ last }}</span>
            <button type="button" class="btn btn--outline btn--sm" :disabled="current >= last" @click="emit('change', current + 1)">
                Berikutnya
            </button>
        </div>
    </nav>
</template>