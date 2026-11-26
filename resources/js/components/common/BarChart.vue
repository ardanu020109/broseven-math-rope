<script setup>
import { computed } from 'vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
    tone: { type: String, default: 'blue' },
});

const max = computed(() => Math.max(1, ...props.items.map((item) => item.value)));

function barHeight(value) {
    return `${Math.max((value / max.value) * 100, value > 0 ? 6 : 2)}%`;
}

const summary = computed(() => props.items.map((item) => `${item.label}: ${item.value}`).join(', '));
</script>

<template>
    <div class="chart" role="img" :aria-label="summary">
        <div class="chart__bars">
            <div v-for="item in items" :key="item.label" class="chart__col" :title="`${item.label}: ${item.value}`">
                <div class="chart__track">
                    <div class="chart__bar" :class="{ 'chart__bar--red': tone === 'red' }" :style="{ height: barHeight(item.value) }">
                        <span class="chart__value">{{ item.value }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="chart__labels">
            <span v-for="item in items" :key="item.label">{{ item.label }}</span>
        </div>
    </div>
</template>