<script setup>
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps({
    question: { type: Object, default: null },
    remainingMs: { type: Number, default: 0 },
    limitMs: { type: Number, default: 15000 },
    sending: { type: Boolean, default: false },
    canAnswer: { type: Boolean, default: false },
    mode: { type: String, default: 'same' },
});

const emit = defineEmits(['submit']);

const value = ref('');
const input = ref(null);

const percent = computed(() => Math.max(0, Math.min(100, (props.remainingMs / props.limitMs) * 100)));
const seconds = computed(() => Math.ceil(props.remainingMs / 1000));

async function focusInput() {
    await nextTick();
    input.value?.focus();
}

watch(() => props.question?.id, () => {
    value.value = '';
    focusInput();
});

watch(() => props.question?.started, (started) => {
    if (started) {
        focusInput();
    }
});

function onInput(event) {
    value.value = event.target.value.replace(/\D/g, '').slice(0, 7);
    event.target.value = value.value;
}

function submit() {
    if (!props.canAnswer || value.value === '') {
        return;
    }

    emit('submit', Number.parseInt(value.value, 10));
    value.value = '';
}
</script>

<template>
    <section class="card question" aria-live="polite">
        <template v-if="question">
            <div class="timer" role="progressbar" aria-label="Sisa waktu soal" :aria-valuenow="seconds" aria-valuemin="0">
                <div class="timer__bar" :class="{ 'timer__bar--low': percent <= 25 }" :style="{ width: `${percent}%` }"></div>
            </div>
            <p class="question__meta">
                {{ mode === 'different' ? 'Soal pribadimu' : 'Soal' }} #{{ question.number }} · sisa {{ seconds }} detik
            </p>

            <div v-if="question.started" class="question__text">{{ question.text }} = ?</div>
            <div v-else class="question__text question__text--wait">Bersiap...</div>

            <form class="question__form" novalidate @submit.prevent="submit">
                <input
                    ref="input"
                    class="answer-input"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    placeholder="Jawabanmu"
                    aria-label="Jawaban"
                    :value="value"
                    :disabled="!canAnswer"
                    @input="onInput"
                >
                <button type="submit" class="btn btn--danger" :class="{ 'btn--loading': sending }" :disabled="!canAnswer || value === ''">
                    Tarik!
                </button>
            </form>

            <p v-if="question.my_answered" class="question__note">
                {{ question.my_correct ? 'Jawabanmu benar!' : 'Jawabanmu salah. Menunggu lawan atau soal berikutnya.' }}
            </p>
            <p v-else-if="question.opponent_answered" class="question__note">Lawan sudah menjawab, cepat!</p>
            <p v-else-if="mode === 'different'" class="question__note">Soalmu berbeda dari lawan. Jawab tanpa menunggu.</p>
        </template>

        <p v-else class="question__note">Menyiapkan soal...</p>
    </section>
</template>