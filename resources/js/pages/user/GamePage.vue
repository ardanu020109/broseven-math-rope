<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import UserLayout from '@/layouts/UserLayout.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import ConnectionBadge from '@/components/game/ConnectionBadge.vue';
import GameArena from '@/components/game/GameArena.vue';
import GameCountdown from '@/components/game/GameCountdown.vue';
import GameResultCard from '@/components/game/GameResultCard.vue';
import MathQuestionPanel from '@/components/game/MathQuestionPanel.vue';
import { getMatch, leaveRoom, submitAnswer } from '@/services/gameService';
import { useRoomRealtime } from '@/composables/useRoomRealtime';
import { useToastStore } from '@/stores/toast';

const route = useRoute();
const router = useRouter();
const toast = useToastStore();

const code = computed(() => String(route.params.code ?? '').toUpperCase());
const state = ref(null);
const loading = ref(true);
const sending = ref(false);
const nowMs = ref(Date.now());
const flash = ref(null);
const leaveOpen = ref(false);
const leaving = ref(false);

let offset = 0;
let tickTimer = null;
let flashTimer = null;
let inFlight = false;
let dirty = false;
let active = true;
const fired = new Set();

const { connection, peers, limits, start: startRealtime, stop: stopRealtime } = useRoomRealtime({
    getCode: () => code.value,
    refresh: fetchState,
    onEvent: handleEvent,
    onForbidden: leaveToDashboard,
    fastMs: 1000,
    slowMs: 8000,
});

const finished = computed(() => ['finished', 'abandoned'].includes(state.value?.status));
const isLive = computed(() => ['countdown', 'playing'].includes(state.value?.status));
const me = computed(() => state.value?.players.find((p) => p.is_me) ?? null);
const opponent = computed(() => state.value?.players.find((p) => !p.is_me) ?? null);
const question = computed(() => state.value?.question ?? null);
const opponentOffline = computed(() => Boolean(opponent.value) && peers.value[opponent.value.user_id] === false);

const modeLabel = computed(() => {
    const s = state.value?.settings;

    return `${s?.question_mode === 'different' ? 'Soal berbeda' : 'Soal sama'} · ${s?.question_time_limit ?? 15} dtk`;
});

const countdownSeconds = computed(() =>
    Math.max(0, Math.ceil(((state.value?.countdown_ends_at_ms ?? 0) - nowMs.value) / 1000)),
);
const remainingMs = computed(() => (question.value ? Math.max(0, question.value.expires_at_ms - nowMs.value) : 0));
const limitMs = computed(() => (state.value?.settings.question_time_limit ?? 15) * 1000);

const canAnswer = computed(
    () => state.value?.status === 'playing'
        && question.value?.started === true
        && !question.value.my_answered
        && remainingMs.value > 0
        && !sending.value,
);

const lastResultText = computed(() => {
    const result = state.value?.last_result;

    if (!result) {
        return '';
    }

    const who = result.winner_user_id === null
        ? 'tidak ada yang menjawab benar'
        : `dijawab benar oleh ${result.winner_user_id === me.value?.user_id ? 'kamu' : opponent.value?.name}`;

    return `Soal #${result.number}: ${result.text} = ${result.correct_answer} (${who})`;
});

function stopAll() {
    active = false;
    clearInterval(tickTimer);
    clearTimeout(flashTimer);
    stopRealtime();
}

async function leaveToDashboard() {
    if (!active) {
        return;
    }

    stopAll();
    toast.error('Pertandingan tidak ditemukan atau kamu bukan anggotanya.');
    await router.replace({ name: 'dashboard' });
}

function applyState(next) {
    offset = next.server_time_ms - Date.now();
    nowMs.value = Date.now() + offset;
    state.value = next;

    if (['finished', 'abandoned'].includes(next.status)) {
        clearInterval(tickTimer);
        stopRealtime();
    }
}

async function fetchState() {
    if (!active) {
        return;
    }

    if (inFlight) {
        dirty = true;

        return;
    }

    inFlight = true;

    try {
        applyState((await getMatch(code.value)).data);
    } catch (error) {
        const status = error.response?.status;

        if (status === 404 && error.response?.data?.code === 'no_match') {
            stopAll();
            await router.replace({ name: 'room', params: { code: code.value } });
        } else if (status === 403 || status === 404) {
            await leaveToDashboard();
        }
    } finally {
        inFlight = false;
        loading.value = false;

        if (dirty && active) {
            dirty = false;
            fetchState();
        }
    }
}

function handleEvent(name, payload) {
    if (name === 'RopePositionUpdated' && state.value?.status === 'playing') {
        // Pembaruan instan tali dan skor; state lengkap menyusul dari server.
        state.value = {
            ...state.value,
            rope_position: payload.rope_position,
            players: state.value.players.map((p) => {
                const fresh = payload.players.find((x) => x.user_id === p.user_id);

                return fresh
                    ? { ...p, score: fresh.score, correct_answers: fresh.correct_answers, wrong_answers: fresh.wrong_answers }
                    : p;
            }),
        };
    } else if (name === 'PlayerDisconnected' && payload.user_id !== me.value?.user_id) {
        toast.warning('Lawan terputus dari pertandingan.');
    } else if (name === 'PlayerReconnected' && payload.user_id !== me.value?.user_id) {
        toast.success('Lawan tersambung kembali.');
    }
}

function trigger(key) {
    if (!fired.has(key)) {
        fired.add(key);
        fetchState();
    }
}

function tick() {
    nowMs.value = Date.now() + offset;

    const current = state.value;

    if (!current) {
        return;
    }

    if (current.status === 'countdown' && nowMs.value >= current.countdown_ends_at_ms) {
        trigger('countdown');
    }

    const q = current.question;

    if (current.status === 'playing' && q) {
        if (!q.started && nowMs.value >= q.issued_at_ms) {
            trigger(`start-${q.id}`);
        }

        if (nowMs.value >= q.expires_at_ms) {
            trigger(`expire-${q.id}`);
        }
    }
}

function showFlash(type, text) {
    flash.value = { type, text };
    clearTimeout(flashTimer);
    flashTimer = setTimeout(() => {
        flash.value = null;
    }, 3000);
}

async function submit(value) {
    if (!canAnswer.value) {
        return;
    }

    sending.value = true;

    try {
        const response = await submitAnswer(code.value, { question_id: question.value.id, answer: value });
        applyState(response.data);

        const { correct, pull } = response.result;

        if (correct) {
            showFlash('success', pull > 1 ? `Benar! Tarikan +${pull} (bonus cepat)` : 'Benar! Tali tertarik ke arahmu.');
        } else {
            showFlash('error', pull < 0 ? 'Salah! Tali bergeser ke arah lawan.' : 'Salah! Tunggu soal berikutnya.');
        }
    } catch (error) {
        const status = error.response?.status;

        if (status === 409) {
            toast.warning(error.response.data.message);
        } else if (status === 422) {
            toast.error('Jawaban tidak valid.');
        } else {
            toast.error(error.response?.data?.message ?? 'Gagal mengirim jawaban.');
        }

        await fetchState();
    } finally {
        sending.value = false;
    }
}

async function confirmLeave() {
    leaving.value = true;

    try {
        const response = await leaveRoom(code.value);
        stopAll();
        toast.success(response.message);
        await router.replace({ name: 'dashboard' });
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal keluar dari pertandingan.');
    } finally {
        leaving.value = false;
        leaveOpen.value = false;
    }
}

onMounted(async () => {
    tickTimer = setInterval(tick, 100);
    await fetchState();

    if (active && state.value && !finished.value) {
        startRealtime();
    }
});

onBeforeUnmount(stopAll);
</script>

<template>
    <UserLayout>
        <LoadingSpinner v-if="loading" label="Memuat pertandingan..." />

        <div v-else-if="state" class="play">
            <header class="play-head">
                <div class="page-head" style="margin-bottom: 0;">
                    <span class="section__eyebrow">Room {{ state.room_code }}</span>
                    <h1>Tarik Tambang Matematika</h1>
                </div>

                <div class="play-head__actions">
                    <span class="chip">{{ modeLabel }}</span>
                    <ConnectionBadge v-if="!finished" :state="connection" />
                    <button v-if="isLive" type="button" class="btn btn--outline-danger btn--sm" @click="leaveOpen = true">
                        Menyerah
                    </button>
                </div>
            </header>

            <div v-if="opponentOffline && isLive" class="banner banner--warn" role="status">
                <span>
                    {{ opponent?.name }} terputus. Jika tidak kembali dalam sekitar {{ limits.forfeit_after }} detik,
                    kamu menang otomatis.
                </span>
            </div>

            <GameArena :rope-position="state.rope_position" :win-position="state.win_position" :players="state.players" />

            <GameResultCard v-if="finished" :state="state" />

            <template v-else>
                <MathQuestionPanel
                    :question="question"
                    :remaining-ms="remainingMs"
                    :limit-ms="limitMs"
                    :mode="state.settings.question_mode"
                    :sending="sending"
                    :can-answer="canAnswer"
                    @submit="submit"
                />

                <div v-if="flash" class="flash" :class="`flash--${flash.type}`" role="status">{{ flash.text }}</div>
                <p v-if="lastResultText" class="last-result">{{ lastResultText }}</p>
            </template>
        </div>

        <GameCountdown v-if="state?.status === 'countdown'" :seconds="countdownSeconds" />

        <ConfirmDialog
            v-model="leaveOpen"
            title="Menyerah?"
            message="Kamu akan dianggap menyerah, lawanmu menang, dan hasilnya tercatat di statistik."
            confirm-text="Ya, menyerah"
            danger
            :loading="leaving"
            @confirm="confirmLeave"
        />
    </UserLayout>
</template>