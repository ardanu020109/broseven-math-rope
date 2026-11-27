<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import UserLayout from '@/layouts/UserLayout.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import ConnectionBadge from '@/components/game/ConnectionBadge.vue';
import PlayerCard from '@/components/game/PlayerCard.vue';
import RoomCodeBadge from '@/components/game/RoomCodeBadge.vue';
import RoomSettingsSummary from '@/components/game/RoomSettingsSummary.vue';
import { cancelRoom, getRoom, leaveRoom, setReady, startMatch } from '@/services/gameService';
import { useRoomRealtime } from '@/composables/useRoomRealtime';
import { STATUS_BADGES, STATUS_LABELS } from '@/constants/game';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const toast = useToastStore();

const code = computed(() => String(route.params.code ?? '').toUpperCase());
const room = ref(null);
const loading = ref(true);
const busy = ref(false);
const leaveOpen = ref(false);

let inFlight = false;
let dirty = false;
let redirected = false;

const { connection, limits, start: startRealtime, stop: stopRealtime } = useRoomRealtime({
    getCode: () => code.value,
    refresh: fetchRoom,
    onEvent: handleEvent,
    onForbidden: backToDashboard,
    fastMs: 2000,
    slowMs: 10000,
});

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

async function backToDashboard() {
    if (redirected) {
        return;
    }

    redirected = true;
    stopRealtime();
    toast.error('Room tidak ditemukan atau kamu bukan anggotanya.');
    await router.replace({ name: 'dashboard' });
}

async function goToGame() {
    redirected = true;
    stopRealtime();
    await router.replace({ name: 'game', params: { code: code.value } });
}

async function fetchRoom() {
    if (redirected) {
        return;
    }

    if (inFlight) {
        dirty = true;

        return;
    }

    inFlight = true;

    try {
        const response = await getRoom(code.value);
        room.value = response.data;

        if (['playing', 'finished'].includes(response.data.status)) {
            await goToGame();
        } else if (response.data.status === 'cancelled') {
            stopRealtime();
        }
    } catch (error) {
        const status = error.response?.status;

        if (status === 403 || status === 404) {
            await backToDashboard();
        }
    } finally {
        inFlight = false;
        loading.value = false;

        if (dirty && !redirected) {
            dirty = false;
            fetchRoom();
        }
    }
}

function handleEvent(name, payload) {
    const mine = auth.user?.id;

    if (name === 'PlayerJoinedRoom' && payload.player?.user_id !== mine) {
        toast.info(`${payload.player.name} bergabung ke room.`);
    } else if (name === 'PlayerDisconnected' && payload.user_id !== mine) {
        toast.warning('Lawan terputus dari room.');
    } else if (name === 'PlayerReconnected' && payload.user_id !== mine) {
        toast.success('Lawan tersambung kembali.');
    }
}

async function start() {
    redirected = false;
    loading.value = true;
    room.value = null;
    await fetchRoom();

    if (room.value && !redirected && room.value.status !== 'cancelled') {
        startRealtime();
    }
}

onMounted(start);
onBeforeUnmount(() => {
    redirected = true;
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
        stopRealtime();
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
                <div class="play-head__actions">
                    <ConnectionBadge :state="connection" />
                    <span class="badge" :class="STATUS_BADGES[room.status]">{{ STATUS_LABELS[room.status] }}</span>
                </div>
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
                <div>
                    <p class="room-status__text" role="status">{{ statusText }}</p>
                    <p v-if="!isCancelled" class="field__hint">
                        Pemain yang tidak aktif lebih dari {{ limits.idle_room_after }} detik dikeluarkan otomatis.
                    </p>
                </div>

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