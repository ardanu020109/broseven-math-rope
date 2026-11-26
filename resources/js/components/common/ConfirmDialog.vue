<script setup>
import AppModal from './AppModal.vue';

defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: 'Konfirmasi' },
    message: { type: String, default: '' },
    confirmText: { type: String, default: 'Ya, lanjutkan' },
    danger: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'confirm']);
</script>

<template>
    <AppModal :model-value="modelValue" :title="title" size="sm" @update:model-value="emit('update:modelValue', $event)">
        <p class="confirm__text">{{ message }}</p>

        <template #footer>
            <button type="button" class="btn btn--outline btn--sm" :disabled="loading" @click="emit('update:modelValue', false)">
                Batal
            </button>
            <button
                type="button"
                class="btn btn--sm"
                :class="[danger ? 'btn--danger' : 'btn--primary', { 'btn--loading': loading }]"
                :disabled="loading"
                @click="emit('confirm')"
            >
                {{ confirmText }}
            </button>
        </template>
    </AppModal>
</template>