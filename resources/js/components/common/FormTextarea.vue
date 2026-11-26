<script setup>
defineProps({
    modelValue: { type: String, default: '' },
    label: { type: String, default: '' },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    rows: { type: Number, default: 4 },
    maxlength: { type: Number, default: undefined },
    name: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const inputId = `textarea-${Math.random().toString(36).slice(2, 9)}`;
</script>

<template>
    <div class="field" :class="{ 'field--error': error }">
        <label v-if="label" class="field__label" :for="inputId">{{ label }}</label>
        <textarea
            :id="inputId"
            class="field__input"
            :name="name"
            :value="modelValue ?? ''"
            :rows="rows"
            :maxlength="maxlength"
            :placeholder="placeholder"
            :aria-invalid="error ? 'true' : 'false'"
            @input="emit('update:modelValue', $event.target.value)"
        ></textarea>
        <p v-if="error" class="field__error" role="alert">{{ error }}</p>
        <p v-else-if="hint" class="field__hint">{{ hint }}</p>
    </div>
</template>