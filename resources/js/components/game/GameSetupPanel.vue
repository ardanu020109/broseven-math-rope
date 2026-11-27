<script setup>
import { computed } from 'vue';
import OperationPicker from './OperationPicker.vue';
import ToggleSwitch from '@/components/common/ToggleSwitch.vue';

const props = defineProps({
    modelValue: { type: Object, required: true },
    limits: { type: Object, required: true },
    loading: { type: Boolean, default: false },
    message: { type: String, default: '' },
    errors: { type: Object, default: () => ({}) },
    highlight: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'submit']);

const update = (patch) => emit('update:modelValue', { ...props.modelValue, ...patch });

const operations = computed({
    get: () => props.modelValue.operations,
    set: (value) => update({ operations: value }),
});

const penalty = computed({
    get: () => props.modelValue.wrong_answer_penalty,
    set: (value) => update({ wrong_answer_penalty: value }),
});

function setLevel(raw) {
    const number = Math.round(Number(raw));
    const { min_level: min, max_level: max } = props.limits;

    update({ level: Number.isFinite(number) ? Math.min(Math.max(number, min), max) : min });
}
</script>

<template>
    <section class="card setup" :class="{ 'is-highlight': highlight }">
        <div>
            <h2 class="card__title">Pengaturan game</h2>
            <p class="card__desc" style="margin-bottom: 0;">Atur sekali, lalu buat room. Lawanmu akan memakai setup ini.</p>
        </div>

        <div v-if="message" class="alert alert--error" role="alert">{{ message }}</div>

        <div>
            <span class="setup__label">Level angka (1 sampai level)</span>
            <div class="chip-row">
                <button
                    v-for="preset in limits.presets"
                    :key="preset"
                    type="button"
                    class="chip-btn"
                    :aria-pressed="modelValue.level === preset"
                    @click="setLevel(preset)"
                >
                    {{ preset }}
                </button>
                <input
                    class="level-input"
                    type="number"
                    inputmode="numeric"
                    :min="limits.min_level"
                    :max="limits.max_level"
                    :value="modelValue.level"
                    aria-label="Level kustom"
                    @change="setLevel($event.target.value)"
                >
            </div>
            <p class="field__hint" style="margin-top: 0.4rem;">
                Level {{ limits.min_level }} sampai {{ limits.max_level }}. Level membatasi angka dalam soal, bukan hasilnya.
            </p>
            <p v-if="errors.level" class="field__error">{{ errors.level }}</p>
        </div>

        <div>
            <span class="setup__label">Jenis operasi (satu soal = satu operasi)</span>
            <OperationPicker v-model="operations" />
            <p v-if="errors.operations || !modelValue.operations.length" class="field__error" style="margin-top: 0.4rem;">
                {{ errors.operations || 'Pilih minimal satu jenis operasi.' }}
            </p>
        </div>

        <ToggleSwitch v-model="penalty" label="Jawaban salah memberi penalti kecil" />

        <button
            type="button"
            class="btn btn--danger"
            :class="{ 'btn--loading': loading }"
            :disabled="loading || !modelValue.operations.length"
            @click="emit('submit')"
        >
            Buat Room
        </button>
    </section>
</template>