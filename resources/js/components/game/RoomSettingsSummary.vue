<script setup>
import { OPERATIONS } from '@/constants/game';

defineProps({
    settings: { type: Object, required: true },
});

const find = (value) => OPERATIONS.find((op) => op.value === value);
</script>

<template>
    <div class="settings-summary">
        <span class="chip">Level {{ settings.level }}</span>
        <span class="chip chip--navy">⏱ {{ settings.question_time_limit ?? 15 }} dtk/soal</span>
        <span class="chip chip--cyan">{{ settings.question_mode === 'different' ? 'Soal berbeda' : 'Soal sama' }}</span>
        <span v-for="value in settings.operations" :key="value" class="chip" :class="`chip--${find(value)?.tone}`">
            <b aria-hidden="true">{{ find(value)?.symbol }}</b>{{ find(value)?.label }}
        </span>
        <span v-if="settings.wrong_answer_penalty" class="chip chip--warn">Penalti jawaban salah</span>
    </div>
</template>