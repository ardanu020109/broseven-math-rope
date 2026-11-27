<script setup>
import { onMounted, ref } from 'vue';
import EmptyState from '@/components/common/EmptyState.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import LeaderboardTable from './LeaderboardTable.vue';
import { getLeaderboard } from '@/services/statsService';

const board = ref(null);
const loading = ref(true);
const error = ref('');

onMounted(async () => {
    try {
        board.value = (await getLeaderboard({ sort: 'wins', limit: 5 })).data;
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Gagal memuat peringkat.';
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div>
        <LoadingSpinner v-if="loading" />
        <div v-else-if="error" class="alert alert--error" role="alert">{{ error }}</div>

        <EmptyState
            v-else-if="!board?.entries.length"
            title="Peringkat belum tersedia"
            description="Peringkat muncul setelah ada pemain yang menyelesaikan pertandingan."
            icon="🥇"
        />

        <template v-else>
            <LeaderboardTable :entries="board.entries" compact />
            <p v-if="board.me.rank" class="field__hint" style="margin-top: 0.75rem;">Peringkatmu saat ini: #{{ board.me.rank }}</p>
            <RouterLink :to="{ name: 'leaderboard' }" class="link" style="display: inline-block; margin-top: 0.5rem;">
                Lihat peringkat lengkap
            </RouterLink>
        </template>
    </div>
</template>