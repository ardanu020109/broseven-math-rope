<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import UserLayout from '@/layouts/UserLayout.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import PlayerCard from '@/components/game/PlayerCard.vue';
import RoomCodeBadge from '@/components/game/RoomCodeBadge.vue';
import RoomSettingsSummary from '@/components/game/RoomSettingsSummary.vue';
import { cancelRoom, getRoom, leaveRoom, setReady, startMatch } from '@/services/gameService';
import { STATUS_BADGES, STATUS_LABELS } from '@/constants/game';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const POLL_MS = 2000;

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const toast = useToastStore();

const code = computed(() => String(route.params.code ?? '').toUpperCase());
const room = ref(null);
const loading = ref(true);
const busy = ref(false);
const leaveOpen = ref(false);

let timer = null;
let inFlight = false;
let redirected = false;

const me = computed(() => room.value?.players.find((p) => p.user_id === auth.user?.id) ?? null);
const leftPlayer = computed(() => room.value?.players.find((p) => p.side === 'left') ?? null);
const rightPlayer = computed(() => room.value?.players.find((p) => p.side === 'right') ?? null);
const bothPresent = computed(() => (room.value?.players.length ?? 0) === 2);
const isCancelled = computed(() => room.value?.status === 'cancelled');

const statusText = computed(() => {
    const current = room.value;

    if (!current) {
        return '';
    }

    if (current.status === 'cancelled') {
        return 'Room ini telah dibatalkan.';
    }

    if (!bothPresent.value) {
        return 'Menunggu lawan masuk. Bagikan kode room ke temanmu.';
    }

    if (current.status === 'ready') {
        return current.is_host
            ? 'Kedua pemain siap! Tekan Mulai Pertandingan.'
            : 'Kedua pemain siap! Menunggu host memulai pertandingan.';
    }

    return me.value?.is_ready
        ? 'Kamu sudah siap. Menunggu lawan menekan Ready.'
        : 'Kedua pemain sudah masuk. Tekan Ready jika kamu siap.';
});

function stopPolling() {
    clearInterval(timer);
    timer = null;
}

function startPolling() {
    stopPolling();
    timer = setInterval(fetchRoom, POLL_MS);
}

async function goToGame() {
    redirected = true;
    stopPolling();
    await router.replace({ name: 'game', params: { code: code.value } });
}

async function fetchRoom() {
    if (inFlight || redirected) {
        return;
    }

    inFlight = true;

    try {
        const response = await getRoom(code.value);
        room.value = response.data;

        if (['playing', 'finished'].includes(response.data.status)) {
            await goToGame();

            return;
        }

        if (response.data.status === 'cancelled') {
            stopPolling();
        }
    } catch (error) {
        const status = error.response?.status;

        if (status === 403 || status === 404) {
            redirected = true;
            stopPolling();
            toast.error('Room tidak ditemukan atau kamu bukan anggotanya.');
            await router.replace({ name: 'dashboard' });
        }
    } finally {
        inFlight = false;
        loading.value = false;
    }
}

async function start() {
    redirected = false;
    loading.value = true;
    room.value = null;
    await fetchRoom();

    if (room.value && !isCancelled.value && !redirected) {
        startPolling();
    }
}

onMounted(start);
onBeforeUnmount(() => {
    redirected = true;
    stopPolling();
});
watch(code, start);

async function toggleReady() {
    if (!me.value || busy.value) {
        return;
    }

    busy.value = true;

    try {
        room.value = (await setReady(code.value, !me.value.is_ready)).data;
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal mengubah status siap.');
        await fetchRoom();
    } finally {
        busy.value = false;
    }
}

async function startGame() {
    if (busy.value) {
        return;
    }

    busy.value = true;

    try {
        await startMatch(code.value);
        await goToGame();
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal memulai pertandingan.');
        await fetchRoom();
    } finally {
        busy.value = false;
    }
}

async function confirmLeave() {
    busy.value = true;

    try {
        const response = room.value.is_host ? await cancelRoom(code.value) : await leaveRoom(code.value);
        redirected = true;
        stopPolling();
        toast.success(response.message);
        await router.replace({ name: 'dashboard' });
    } catch (error) {
        toast.error(error.response?.data?.message ?? 'Gagal keluar dari room.');
    } finally {
        busy.value = false;
        leaveOpen.value = false;
    }
}
</script>

<template>
    <UserLayout>
        <LoadingSpinner v-if="loading" label="Memuat room..." />

        <template v-else-if="room">
            <header class="room-head">
                <div>
                    <span class="section__eyebrow">Room multiplayer</span>
                    <h1>Arena Tarik Tambang</h1>
                </div>
                <span class="badge" :class="STATUS_BADGES[room.status]">{{ STATUS_LABELS[room.status] }}</span>
            </header>

            <section class="card room-code">
                <RoomCodeBadge :code="room.code" />
                <RoomSettingsSummary :settings="room.settings" />
            </section>

            <section class="room-arena" aria-label="Pemain dalam room">
                <PlayerCard side="left" :player="leftPlayer" :is-me="leftPlayer?.user_id === auth.user?.id" />

                <div class="room-vs" aria-hidden="true">
                    <span class="room-vs__label">VS</span>
                    <span class="room-vs__rope"></span>
                </div>

                <PlayerCard side="right" :player="rightPlayer" :is-me="rightPlayer?.user_id === auth.user?.id" />
            </section>

            <section class="card room-status">
                <p class="room-status__text" role="status">{{ statusText }}</p>

                <div class="room-status__actions">
                    <template v-if="!isCancelled">
                        <button
                            v-if="me"
                            type="button"
                            class="btn btn--lg"
                            :class="[me.is_ready ? 'btn--outline' : 'btn--primary', { 'btn--loading': busy }]"
                            :disabled="busy || !bothPresent || !room.is_open"
                            @click="toggleReady"
                        >
                            {{ me.is_ready ? 'Batal siap' : 'Ready!' }}
                        </button>

                        <button
                            v-if="room.is_host && room.status === 'ready'"
                            type="button"
                            class="btn btn--danger btn--lg"
                            :class="{ 'btn--loading': busy }"
                            :disabled="busy"
                            @click="startGame"
                        >
                            Mulai Pertandingan
                        </button>

                        <button type="button" class="btn btn--outline-danger" :disabled="busy" @click="leaveOpen = true">
                            {{ room.is_host ? 'Batalkan Room' : 'Keluar dari Room' }}
                        </button>
                    </template>

                    <RouterLink v-else :to="{ name: 'dashboard' }" class="btn btn--primary">Kembali ke Dashboard</RouterLink>
                </div>
            </section>
        </template>

        <ConfirmDialog
            v-model="leaveOpen"
            :title="room?.is_host ? 'Batalkan room?' : 'Keluar dari room?'"
            :message="room?.is_host
                ? 'Room akan dibatalkan untuk semua pemain dan kodenya tidak bisa dipakai lagi.'
                : 'Kamu akan keluar dan room dibuka kembali untuk pemain lain.'"
            :confirm-text="room?.is_host ? 'Ya, batalkan' : 'Ya, keluar'"
            danger
            :loading="busy"
            @confirm="confirmLeave"
        />
    </UserLayout>
</template>