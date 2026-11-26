<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, default: '' },
    type: { type: String, default: 'text' },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    autocomplete: { type: String, default: 'off' },
    name: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const inputId = `field-${Math.random().toString(36).slice(2, 9)}`;
const reveal = ref(false);

const isPassword = computed(() => props.type === 'password');
const currentType = computed(() => (isPassword.value && reveal.value ? 'text' : props.type));
</script>

<template>
    <div class="field" :class="{ 'field--error': error }">
        <label v-if="label" class="field__label" :for="inputId">{{ label }}</label>

        <div class="field__control">
            <input
                :id="inputId"
                class="field__input"
                :class="{ 'field__input--action': isPassword }"
                :type="currentType"
                :name="name"
                :value="modelValue"
                :placeholder="placeholder"
                :autocomplete="autocomplete"
                :required="required"
                :disabled="disabled"
                :aria-invalid="error ? 'true' : 'false'"
                @input="emit('update:modelValue', $event.target.value)"
            >
            <button
                v-if="isPassword"
                type="button"
                class="field__action"
                :aria-pressed="reveal"
                @click="reveal = !reveal"
            >
                {{ reveal ? 'Sembunyi' : 'Lihat' }}
            </button>
        </div>

        <p v-if="error" class="field__error" role="alert">{{ error }}</p>
        <p v-else-if="hint" class="field__hint">{{ hint }}</p>
    </div>
</template>