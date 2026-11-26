<script setup>
import { ref } from 'vue';

const props = defineProps({
    label: { type: String, required: true },
    hint: { type: String, default: '' },
    url: { type: String, default: null },
    loading: { type: Boolean, default: false },
    error: { type: String, default: '' },
    maxMb: { type: Number, default: 2 },
});

const emit = defineEmits(['select', 'remove']);

const ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];
const input = ref(null);
const localError = ref('');

function pick(event) {
    const file = event.target.files?.[0];
    event.target.value = '';

    if (!file) {
        return;
    }

    localError.value = '';

    if (!ALLOWED.includes(file.type)) {
        localError.value = 'Format harus JPG, PNG, atau WEBP.';
        return;
    }

    if (file.size > props.maxMb * 1024 * 1024) {
        localError.value = `Ukuran maksimal ${props.maxMb} MB.`;
        return;
    }

    emit('select', file);
}
</script>

<template>
    <div class="field" :class="{ 'field--error': error || localError }">
        <span class="field__label">{{ label }}</span>

        <div class="uploader">
            <div class="uploader__preview">
                <img v-if="url" :src="url" :alt="`Pratinjau ${label}`">
                <span v-else>Belum ada gambar</span>
            </div>

            <div class="uploader__actions">
                <button
                    type="button"
                    class="btn btn--outline btn--sm"
                    :class="{ 'btn--loading': loading }"
                    :disabled="loading"
                    @click="input.click()"
                >
                    {{ url ? 'Ganti gambar' : 'Pilih gambar' }}
                </button>
                <button v-if="url" type="button" class="btn btn--outline-danger btn--sm" :disabled="loading" @click="emit('remove')">
                    Hapus
                </button>
            </div>

            <input ref="input" class="avatar-uploader__input" type="file" accept="image/jpeg,image/png,image/webp" @change="pick">
        </div>

        <p v-if="error || localError" class="field__error" role="alert">{{ error || localError }}</p>
        <p v-else-if="hint" class="field__hint">{{ hint }}</p>
    </div>
</template>