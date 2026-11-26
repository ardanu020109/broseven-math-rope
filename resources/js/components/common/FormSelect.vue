<script setup>
defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, default: '' },
    options: { type: Array, default: () => [] },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    name: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const inputId = `select-${Math.random().toString(36).slice(2, 9)}`;
</script>

<template>
    <div class="field" :class="{ 'field--error': error }">
        <label v-if="label" class="field__label" :for="inputId">{{ label }}</label>
        <select
            :id="inputId"
            class="field__input"
            :name="name"
            :value="modelValue"
            @change="emit('update:modelValue', $event.target.value)"
        >
            <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
        <p v-if="error" class="field__error" role="alert">{{ error }}</p>
        <p v-else-if="hint" class="field__hint">{{ hint }}</p>
    </div>
</template>