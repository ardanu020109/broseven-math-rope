<script setup>
import { computed } from 'vue';
import { OPERATIONS } from '@/constants/game';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue']);

const allSelected = computed(() => props.modelValue.length === OPERATIONS.length);

function toggle(value) {
    const selected = new Set(props.modelValue);

    if (selected.has(value)) {
        selected.delete(value);
    } else {
        selected.add(value);
    }

    emit('update:modelValue', OPERATIONS.map((op) => op.value).filter((v) => selected.has(v)));
}

function selectAll() {
    emit('update:modelValue', OPERATIONS.map((op) => op.value));
}
</script>

<template>
    <div>
        <div class="op-picker">
            <button
                v-for="op in OPERATIONS"
                :key="op.value"
                type="button"
                class="op-pick"
                :class="`op-pick--${op.tone}`"
                :aria-pressed="modelValue.includes(op.value)"
                @click="toggle(op.value)"
            >
                <span class="op-pick__symbol" aria-hidden="true">{{ op.symbol }}</span>
                <span class="op-pick__name">{{ op.label }}</span>
                <span class="op-pick__check" aria-hidden="true">✓</span>
            </button>
        </div>
        <button v-if="!allSelected" type="button" class="link" style="margin-top: 0.6rem;" @click="selectAll">
            Pilih semua operasi
        </button>
    </div>
</template>