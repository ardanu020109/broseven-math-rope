<script setup>
import { computed, onMounted, ref } from 'vue';
import UserLayout from '@/layouts/UserLayout.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import LeaderboardTable from '@/components/game/LeaderboardTable.vue';
import { getLeaderboard } from '@/services/statsService';

const TABS = [
    { id: 'wins', label: 'Kemenangan' },
    { id: 'win_rate', label: 'Win rate' },
    { id: 'matches', label: 'Total pertandingan' },
];

const sort = ref('wins');
const board = ref(null);
const loading = ref(true);
const error = ref('');
let requestId = 0;

async function load() {
    const current = ++requestId;
    loading.value = true;
    error.value = '';

    try {
        const response = await getLeaderboard({ sort: sort.value, limit: 50 });

        if (current === requestId) {
            board.value = response.data;
        }
    } catch (e) {
        if (current === requestId) {
            error.value = e.response?.data?.message ?? 'Gagal memuat peringkat.';
        }
    } finally {
        if (current === requestId) {
            loading.value = false;
        }
    }
}

function select(id) {
    if (sort.value !== id) {
        sort.value = id;
        load();
    }
}

onMounted(load);

const rule = computed(() => ({
    wins: 'Urutan: jumlah kemenangan, lalu win rate, lalu total pertandingan. Nilai yang sama berbagi peringkat.',
    win_rate: `Hanya pemain dengan minimal ${board.value?.min_matches ?? 5} pertandingan yang dihitung agar adil.`,
    matches: 'Urutan: total pertandingan, lalu kemenangan, lalu win rate.',
})[sort.value]);
</script>

<template>
    <UserLayout>
        <div class="page-head">
            <h1>Peringkat</h1>
            <p>{{ rule }}</p>
        </div>

        <div class="tabs scroll-thin" role="tablist">
            <button
                v-for="tab in TABS"
                :key="tab.id"
                type="button"
                role="tab"
                class="tab"
                :class="{ 'tab--active': sort === tab.id }"
                :aria-selected="sort === tab.id"
                @click="select(tab.id)"
            >
                {{ tab.label }}
            </button>
        </div>

        <div v-if="error" class="alert alert--error" role="alert">
            {{ error }}
            <button type="button" class="link" @click="load">Coba lagi</button>
        </div>

        <LoadingSpinner v-if="loading && !board" />

        <template v-else-if="board">
            <section class="standing">
                <div v-if="board.me.rank">
                    <div class="standing__rank">#{{ board.me.rank }}</div>
                    <p>Peringkatmu di papan ini</p>
                </div>
                <div v-else>
                    <div class="standing__rank">-</div>
                    <p>
                        Mainkan minimal {{ board.me.min_matches }} pertandingan untuk masuk papan ini
                        (kamu: {{ board.me.total_matches }}).
                    </p>
                </div>
                <RouterLink :to="{ name: 'dashboard' }" class="btn btn--danger btn--sm">Main sekarang</RouterLink>
            </section>

            <div :style="{ opacity: loading ? 0.6 : 1 }">
                <LeaderboardTable v-if="board.entries.length" :entries="board.entries" />
                <EmptyState
                    v-else
                    title="Belum ada pemain di papan ini"
                    description="Peringkat muncul setelah ada pemain yang menyelesaikan pertandingan."
                    icon="🥇"
                />
            </div>
        </template>
    </UserLayout>
</template>