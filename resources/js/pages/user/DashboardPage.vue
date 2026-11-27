<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import UserLayout from '@/layouts/UserLayout.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import StatCard from '@/components/common/StatCard.vue';
import RecentMatches from '@/components/game/RecentMatches.vue';
import LeaderboardPanel from '@/components/game/LeaderboardPanel.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import ArenaPreview from '@/components/public/ArenaPreview.vue';
import GameSetupPanel from '@/components/game/GameSetupPanel.vue';
import JoinRoomModal from '@/components/game/JoinRoomModal.vue';
import { createRoom, getOverview } from '@/services/gameService';
import { OPERATIONS } from '@/constants/game';
import { useApiErrors } from '@/composables/useApiErrors';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const router = useRouter();
const auth = useAuthStore();
const toast = useToastStore();
const { errors, message, reset, capture } = useApiErrors();

const overview = ref(null);
const loading = ref(true);
const loadError = ref('');
const creating = ref(false);
const joinOpen = ref(false);
const highlight = ref(false);
const setupEl = ref(null);

// Harus ref (bukan reactive const) agar v-model dapat mengganti nilainya.
const setup = ref({
    level: 10,
    operations: ['multiplication', 'addition'],
    wrong_answer_penalty: false,
    question_mode: 'same',
    question_time_limit: 15,
});

function applyLastSettings(data) {
    const { limits } = data;
    const last = data.last_settings ?? {};
    const validOps = OPERATIONS.map((op) => op.value);
    const ops = Array.isArray(last.operations) ? last.operations.filter((op) => validOps.includes(op)) : [];

    setup.value = {
        level: Math.min(Math.max(Number(last.level) || limits.default_level, limits.min_level), limits.max_level),
        operations: ops.length ? ops : ['multiplication', 'addition'],
        wrong_answer_penalty: Boolean(last.wrong_answer_penalty),
        question_mode: ['same', 'different'].includes(last.question_mode)
            ? last.question_mode
            : limits.default_question_mode,
        question_time_limit: Math.min(
            Math.max(Number(last.question_time_limit) || limits.default_time, limits.min_time),
            limits.max_time,
        ),
    };
}

async function load() {
    loading.value = true;
    loadError.value = '';

    try {
        overview.value = (await getOverview()).data;
        applyLastSettings(overview.value);
    } catch (error) {
        loadError.value = error.response?.data?.message ?? 'Gagal memuat dashboard.';
    } finally {
        loading.value = false;
    }
}

onMounted(load);

function openRoom(code) {
    return router.push({ name: 'room', params: { code } });
}

function focusSetup() {
    setupEl.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    highlight.value = true;
    setTimeout(() => {
        highlight.value = false;
    }, 1400);
}

async function createFromSetup() {
    if (creating.value) {
        return;
    }

    if (!setup.value.operations.length) {
        toast.warning('Pilih minimal satu jenis operasi.');
        focusSetup();

        return;
    }

    reset();
    creating.value = true;

    try {
        const response = await createRoom({ ...setup.value, operations: [...setup.value.operations] });
        toast.success(response.message);
        await openRoom(response.data.code);
    } catch (error) {
        const data = error.response?.data;

        if (data?.code === 'already_in_room' && data.room_code) {
            toast.warning(data.message);
            await openRoom(data.room_code);
        } else {
            capture(error);
        }
    } finally {
        creating.value = false;
    }
}

function playNow() {
    if (overview.value?.active_room_code) {
        openRoom(overview.value.active_room_code);
    } else {
        createFromSetup();
    }
}
</script>

<template>
    <UserLayout>
        <section class="player-hero">
            <div class="player-hero__who">
                <UserAvatar :user="auth.user" :size="72" />
                <div>
                    <h1>Halo, {{ auth.user?.name }}!</h1>
                    <p>Siap menarik tali kemenangan?</p>
                </div>
            </div>

            <div class="player-hero__actions">
                <button type="button" class="btn btn--danger btn--lg" :disabled="loading || creating" @click="playNow">
                    Play Now
                </button>
                <button type="button" class="btn btn--ghost" :disabled="loading" @click="focusSetup">Create Room</button>
                <button type="button" class="btn btn--ghost" :disabled="loading" @click="joinOpen = true">Join Room</button>
            </div>
        </section>

        <LoadingSpinner v-if="loading" />

        <div v-else-if="loadError" class="alert alert--error page-note" role="alert">
            {{ loadError }}
            <button type="button" class="link" @click="load">Coba lagi</button>
        </div>

        <template v-else-if="overview">
            <div v-if="overview.active_room_code" class="banner">
                <span>Kamu masih berada di room <strong>{{ overview.active_room_code }}</strong>.</span>
                <button type="button" class="btn btn--primary btn--sm" @click="openRoom(overview.active_room_code)">
                    Lanjutkan room
                </button>
            </div>

            <div class="stat-grid">
                <StatCard label="Total pertandingan" :value="overview.statistics.total_matches" icon="🎮" tone="blue" />
                <StatCard label="Kemenangan" :value="overview.statistics.wins" icon="🏆" tone="green" />
                <StatCard label="Kekalahan" :value="overview.statistics.losses" icon="💥" tone="red" />
                <StatCard label="Win rate" :value="`${overview.statistics.win_rate}%`" icon="📈" tone="navy" />
                <StatCard label="Peringkat" :value="overview.rank ? '#' + overview.rank : '-'" icon="🥇" tone="cyan" hint="berdasarkan kemenangan" />
                <StatCard label="Akurasi jawaban" :value="overview.statistics.accuracy === null ? '-' : overview.statistics.accuracy + '%'" icon="🎯" tone="blue" />
            </div>

            <div class="game-grid">
                <div ref="setupEl">
                    <GameSetupPanel
                        v-model="setup"
                        :limits="overview.limits"
                        :loading="creating"
                        :message="message"
                        :errors="errors"
                        :highlight="highlight"
                        @submit="createFromSetup"
                    />
                </div>

                <section class="arena-card">
                    <h2 class="arena-card__title">Arena</h2>
                    <ArenaPreview />
                </section>
            </div>

            <div class="game-grid game-grid--even">
                <section class="card">
                    <h2 class="card__title">Riwayat pertandingan</h2>
                    <RecentMatches />
                </section>

                <section class="card">
                    <h2 class="card__title">Leaderboard</h2>
                    <LeaderboardPanel />
                </section>
            </div>
        </template>

        <JoinRoomModal v-model="joinOpen" :current="setup" @joined="openRoom" />
    </UserLayout>
</template>