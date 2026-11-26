<script setup>
import { formatNumber } from '@/composables/useFormat';

defineProps({
    label: { type: String, required: true },
    value: { type: [Number, String], default: 0 },
    hint: { type: String, default: '' },
    tone: { type: String, default: 'blue' },
    icon: { type: String, default: '' },
});
</script>

<template>
    <article class="stat-card" :class="`stat-card--${tone}`">
        <span class="stat-card__icon" aria-hidden="true">{{ icon }}</span>
        <div>
            <div class="stat-card__value">{{ typeof value === 'number' ? formatNumber(value) : value }}</div>
            <div class="stat-card__label">{{ label }}</div>
            <div v-if="hint" class="stat-card__hint">{{ hint }}</div>
        </div>
    </article>
</template>