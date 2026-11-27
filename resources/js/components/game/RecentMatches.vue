<script setup>
import { onMounted, ref } from 'vue';
import EmptyState from '@/components/common/EmptyState.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import MatchRow from './MatchRow.vue';
import { getHistory } from '@/services/statsService';

const matches = ref([]);
const loading = ref(true);
const error = ref('');

onMounted(async () => {
    try {
        matches.value = (await getHistory({ per_page: 5 })).data;
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Gagal memuat riwayat.';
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
            v-else-if="!matches.length"
            title="Belum ada pertandingan"
            description="Riwayat pertandinganmu akan muncul di sini setelah kamu bermain."
            icon="🕘"
        />

        <template v-else>
            <div class="match-list">
                <MatchRow v-for="match in matches" :key="match.id" :match="match" compact />
            </div>
            <RouterLink :to="{ name: 'history' }" class="link" style="display: inline-block; margin-top: 1rem;">
                Lihat semua riwayat
            </RouterLink>
        </template>
    </div>
</template>