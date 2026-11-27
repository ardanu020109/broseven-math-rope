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

const MODES = [
    {
        value: 'same',
        icon: '⚡',
        title: 'Soal sama',
        text: 'Kedua pemain menjawab soal yang sama. Yang benar dan tercepat menarik tali.',
    },
    {
        value: 'different',
        icon: '🎯',
        title: 'Soal berbeda',
        text: 'Tiap pemain punya soal dan timer sendiri, jalan masing-masing tanpa berebut.',
    },
];

function update(patch) {
    emit('update:modelValue', { ...props.modelValue, ...patch });
}

function clamp(raw, min, max) {
    const number = Math.round(Number(raw));

    return Number.isFinite(number) ? Math.min(Math.max(number, min), max) : min;
}

function setLevel(raw) {
    update({ level: clamp(raw, props.limits.min_level, props.limits.max_level) });
}

function setTime(raw) {
    update({ question_time_limit: clamp(raw, props.limits.min_time, props.limits.max_time) });
}

function onLevelChange(event) {
    const value = clamp(event.target.value, props.limits.min_level, props.limits.max_level);
    event.target.value = value;
    setLevel(value);
}

function onTimeChange(event) {
    const value = clamp(event.target.value, props.limits.min_time, props.limits.max_time);
    event.target.value = value;
    setTime(value);
}

const operations = computed({
    get: () => props.modelValue.operations,
    set: (value) => update({ operations: value }),
});

const penalty = computed({
    get: () => props.modelValue.wrong_answer_penalty,
    set: (value) => update({ wrong_answer_penalty: value }),
});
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
                    @change="onLevelChange"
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

        <div>
            <span class="setup__label">Waktu per soal</span>
            <div class="chip-row">
                <button
                    v-for="preset in limits.time_presets"
                    :key="preset"
                    type="button"
                    class="chip-btn"
                    :aria-pressed="modelValue.question_time_limit === preset"
                    @click="setTime(preset)"
                >
                    {{ preset }} dtk
                </button>
                <input
                    class="level-input"
                    type="number"
                    inputmode="numeric"
                    :min="limits.min_time"
                    :max="limits.max_time"
                    :value="modelValue.question_time_limit"
                    aria-label="Waktu per soal dalam detik"
                    @change="onTimeChange"
                >
                <span class="unit-label">detik</span>
            </div>
            <p class="field__hint" style="margin-top: 0.4rem;">
                {{ limits.min_time }} sampai {{ limits.max_time }} detik. Soal yang tidak dijawab hingga waktu habis diganti soal baru.
            </p>
            <p v-if="errors.question_time_limit" class="field__error">{{ errors.question_time_limit }}</p>
        </div>

        <div>
            <span class="setup__label">Mode soal untuk dua pemain</span>
            <div class="mode-picker">
                <button
                    v-for="mode in MODES"
                    :key="mode.value"
                    type="button"
                    class="mode-pick"
                    :aria-pressed="modelValue.question_mode === mode.value"
                    @click="update({ question_mode: mode.value })"
                >
                    <span class="mode-pick__title"><span aria-hidden="true">{{ mode.icon }}</span>{{ mode.title }}</span>
                    <span class="mode-pick__text">{{ mode.text }}</span>
                </button>
            </div>
            <p v-if="errors.question_mode" class="field__error" style="margin-top: 0.4rem;">{{ errors.question_mode }}</p>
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