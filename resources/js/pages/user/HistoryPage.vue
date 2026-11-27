<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import UserLayout from '@/layouts/UserLayout.vue';
import DateField from '@/components/common/DateField.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import FormSelect from '@/components/common/FormSelect.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import Pagination from '@/components/common/Pagination.vue';
import MatchRow from '@/components/game/MatchRow.vue';
import { getHistory } from '@/services/statsService';

const resultOptions = [
    { value: 'all', label: 'Semua hasil' },
    { value: 'win', label: 'Menang' },
    { value: 'loss', label: 'Kalah' },
];

const filters = reactive({ result: 'all', from: '', to: '' });
const page = ref(1);
const matches = ref([]);
const meta = ref(null);
const loading = ref(true);
const error = ref('');
let requestId = 0;

async function load() {
    const current = ++requestId;
    loading.value = true;
    error.value = '';

    try {
        const params = { page: page.value, per_page: 10 };

        if (filters.result !== 'all') {
            params.result = filters.result;
        }

        if (filters.from) {
            params.from = filters.from;
        }

        if (filters.to) {
            params.to = filters.to;
        }

        const response = await getHistory(params);

        if (current === requestId) {
            matches.value = response.data;
            meta.value = response.meta;
        }
    } catch (e) {
        if (current === requestId) {
            error.value = e.response?.data?.message ?? 'Gagal memuat riwayat.';
        }
    } finally {
        if (current === requestId) {
            loading.value = false;
        }
    }
}

watch(() => [filters.result, filters.from, filters.to], () => {
    page.value = 1;
    load();
});

onMounted(load);

function goTo(target) {
    page.value = target;
    load();
}

function reset() {
    Object.assign(filters, { result: 'all', from: '', to: '' });
}

const hasFilters = computed(() => filters.result !== 'all' || filters.from !== '' || filters.to !== '');
</script>

<template>
    <UserLayout>
        <div class="page-head">
            <h1>Riwayat Pertandingan</h1>
            <p>Semua pertandingan yang sudah kamu selesaikan, dari yang terbaru.</p>
        </div>

        <div class="filters">
            <FormSelect v-model="filters.result" label="Hasil" :options="resultOptions" />
            <DateField v-model="filters.from" label="Dari tanggal" :max="filters.to" />
            <DateField v-model="filters.to" label="Sampai tanggal" align="end" :min="filters.from" />
            <button type="button" class="btn btn--outline btn--sm" :disabled="!hasFilters" @click="reset">Reset</button>
        </div>

        <div v-if="error" class="alert alert--error" role="alert">
            {{ error }}
            <button type="button" class="link" @click="load">Coba lagi</button>
        </div>

        <LoadingSpinner v-if="loading && !matches.length" />

        <template v-else>
            <div v-if="matches.length" class="match-list" :style="{ opacity: loading ? 0.6 : 1 }">
                <MatchRow v-for="match in matches" :key="match.id" :match="match" />
            </div>

            <EmptyState
                v-else-if="!error"
                :title="hasFilters ? 'Tidak ada hasil' : 'Belum ada pertandingan'"
                :description="hasFilters ? 'Coba ubah atau reset filter.' : 'Mainkan pertandingan pertamamu, lalu riwayatnya muncul di sini.'"
                icon="🕘"
            >
                <button v-if="hasFilters" type="button" class="btn btn--primary btn--sm" @click="reset">Reset filter</button>
                <RouterLink v-else :to="{ name: 'dashboard' }" class="btn btn--primary btn--sm">Main sekarang</RouterLink>
            </EmptyState>

            <Pagination :meta="meta" @change="goTo" />
        </template>
    </UserLayout>
</template>