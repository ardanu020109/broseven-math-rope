<script setup>
import { computed, onMounted, ref } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import BarChart from '@/components/common/BarChart.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import FormSelect from '@/components/common/FormSelect.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import StatCard from '@/components/common/StatCard.vue';
import LeaderboardTable from '@/components/game/LeaderboardTable.vue';
import { OPERATIONS } from '@/constants/game';
import { formatDuration } from '@/composables/useDuration';
import { getGameStats } from '@/services/statsService';

const dayOptions = [
    { value: '7', label: '7 hari terakhir' },
    { value: '14', label: '14 hari terakhir' },
    { value: '30', label: '30 hari terakhir' },
];

const days = ref('14');
const data = ref(null);
const loading = ref(true);
const error = ref('');
let requestId = 0;

async function load() {
    const current = ++requestId;
    loading.value = true;
    error.value = '';

    try {
        const response = await getGameStats(days.value);

        if (current === requestId) {
            data.value = response.data;
        }
    } catch (e) {
        if (current === requestId) {
            error.value = e.response?.data?.message ?? 'Gagal memuat statistik.';
        }
    } finally {
        if (current === requestId) {
            loading.value = false;
        }
    }
}

function onDaysChange(value) {
    days.value = value;
    load();
}

onMounted(load);

const activity = computed(() => data.value?.activity.map((d) => ({ label: d.label, value: d.matches })) ?? []);
const symbol = (value) => OPERATIONS.find((op) => op.value === value)?.symbol ?? '';
const totalModes = computed(() => (data.value ? data.value.by_mode.same + data.value.by_mode.different : 0));
const percent = (value) => (totalModes.value > 0 ? Math.round((value / totalModes.value) * 100) : 0);
</script>

<template>
    <AdminLayout>
        <div class="page-head page-head--row">
            <div>
                <h1>Statistik Game</h1>
                <p>Ringkasan seluruh pertandingan, akurasi jawaban, dan pemain teratas.</p>
            </div>
            <div style="min-width: 190px;">
                <FormSelect :model-value="days" label="Rentang aktivitas" :options="dayOptions" @update:model-value="onDaysChange" />
            </div>
        </div>

        <div v-if="error" class="alert alert--error" role="alert">
            {{ error }}
            <button type="button" class="link" @click="load">Coba lagi</button>
        </div>

        <LoadingSpinner v-if="loading && !data" />

        <template v-else-if="data">
            <div class="stat-grid" :style="{ opacity: loading ? 0.6 : 1 }">
                <StatCard label="Total pertandingan" :value="data.matches.total" icon="🎮" tone="blue" />
                <StatCard label="Selesai (tali)" :value="data.matches.finished" icon="🏁" tone="green" />
                <StatCard label="Lawan menyerah" :value="data.matches.forfeited" icon="🏳️" tone="red" />
                <StatCard label="Dibatalkan" :value="data.matches.cancelled" icon="🚫" tone="navy" />
                <StatCard label="Sedang berlangsung" :value="data.matches.in_progress" icon="⚡" tone="red" />
                <StatCard label="Durasi rata-rata" :value="formatDuration(data.matches.avg_duration_seconds)" icon="⏱" tone="cyan" hint="menit:detik" />
                <StatCard label="Total jawaban" :value="data.answers.total" icon="✍️" tone="blue" />
                <StatCard
                    label="Akurasi jawaban"
                    :value="data.answers.accuracy === null ? '-' : data.answers.accuracy + '%'"
                    icon="🎯"
                    tone="green"
                />
                <StatCard
                    label="Respons benar rata-rata"
                    :value="data.answers.avg_response_ms === null ? '-' : (data.answers.avg_response_ms / 1000).toFixed(1) + ' dtk'"
                    icon="💨"
                    tone="navy"
                />
            </div>

            <div class="dash-grid">
                <section class="card">
                    <h2 class="card__title">Pertandingan per hari</h2>
                    <p class="card__desc">{{ data.days }} hari terakhir (dd/mm).</p>
                    <BarChart :items="activity" />
                </section>

                <section class="card">
                    <h2 class="card__title">Akurasi per operasi</h2>
                    <p class="card__desc">Persentase jawaban benar pada tiap jenis operasi.</p>

                    <div class="bar-list">
                        <div v-for="op in data.by_operation" :key="op.operation" class="bar-row">
                            <div>
                                <strong>{{ symbol(op.operation) }} {{ op.label }}</strong>
                                <small>{{ op.answers }} jawaban · {{ op.questions }} soal</small>
                            </div>
                            <div class="bar" role="img" :aria-label="`${op.label}: akurasi ${op.accuracy ?? 0}%`">
                                <span :style="{ width: `${op.accuracy ?? 0}%` }"></span>
                            </div>
                            <div class="bar-row__value">{{ op.accuracy === null ? '-' : op.accuracy + '%' }}</div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="dash-grid">
                <section class="card">
                    <h2 class="card__title">Mode soal</h2>
                    <p class="card__desc">Proporsi pertandingan berdasarkan mode soal.</p>

                    <div class="bar-list">
                        <div class="bar-row">
                            <div><strong>Soal sama</strong><small>{{ data.by_mode.same }} pertandingan</small></div>
                            <div class="bar"><span :style="{ width: `${percent(data.by_mode.same)}%` }"></span></div>
                            <div class="bar-row__value">{{ percent(data.by_mode.same) }}%</div>
                        </div>
                        <div class="bar-row">
                            <div><strong>Soal berbeda</strong><small>{{ data.by_mode.different }} pertandingan</small></div>
                            <div class="bar"><span :style="{ width: `${percent(data.by_mode.different)}%` }"></span></div>
                            <div class="bar-row__value">{{ percent(data.by_mode.different) }}%</div>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <h2 class="card__title">Pemain teratas</h2>
                    <p class="card__desc">Berdasarkan jumlah kemenangan.</p>

                    <LeaderboardTable v-if="data.top_players.length" :entries="data.top_players" compact />
                    <EmptyState v-else title="Belum ada data" description="Belum ada pemain yang menyelesaikan pertandingan." icon="🥇" />
                </section>
            </div>
        </template>
    </AdminLayout>
</template>