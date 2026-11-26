<script setup>
import { computed, onMounted, ref } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import StatCard from '@/components/common/StatCard.vue';
import BarChart from '@/components/common/BarChart.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import { getDashboard } from '@/services/adminService';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const data = ref(null);
const loading = ref(true);
const error = ref('');

async function load() {
    loading.value = true;
    error.value = '';

    try {
        data.value = (await getDashboard()).data;
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Gagal memuat dashboard.';
    } finally {
        loading.value = false;
    }
}

onMounted(load);

const matchesChart = computed(() => data.value?.activity.map((d) => ({ label: d.label, value: d.matches })) ?? []);
const usersChart = computed(() => data.value?.activity.map((d) => ({ label: d.label, value: d.new_users })) ?? []);

const links = [
    { label: 'Kelola Pengguna', icon: '👥', to: { name: 'admin.users' } },
    { label: 'Pengaturan Website', icon: '🎨', to: { name: 'admin.settings' } },
    { label: 'Kelola FAQ', icon: '❓', to: { name: 'admin.faqs' } },
];
</script>

<template>
    <AdminLayout>
        <section class="welcome">
            <div>
                <h1>Halo, {{ auth.user?.name }}!</h1>
                <p>Ringkasan aktivitas BroSeven! Math Rope.</p>
            </div>
        </section>

        <LoadingSpinner v-if="loading" />

        <div v-else-if="error" class="alert alert--error page-note" role="alert">
            {{ error }}
            <button type="button" class="link" @click="load">Coba lagi</button>
        </div>

        <template v-else-if="data">
            <div class="stat-grid">
                <StatCard label="Total pengguna" :value="data.users.total" icon="👥" tone="blue" hint="Tidak termasuk Super Admin" />
                <StatCard label="Pengguna aktif" :value="data.users.active" icon="✅" tone="green" />
                <StatCard label="Pengguna nonaktif" :value="data.users.inactive" icon="⛔" tone="red" />
                <StatCard label="Total room" :value="data.rooms.total" icon="🏠" tone="navy" :hint="`${data.rooms.open} room terbuka`" />
                <StatCard label="Total pertandingan" :value="data.matches.total" icon="🎮" tone="cyan" :hint="`${data.matches.finished} selesai`" />
                <StatCard label="Sedang berlangsung" :value="data.matches.playing" icon="⚡" tone="red" />
            </div>

            <div class="dash-grid">
                <section class="card">
                    <h2 class="card__title">Pertandingan 7 hari terakhir</h2>
                    <p class="card__desc">Jumlah pertandingan yang dibuat per hari.</p>
                    <BarChart :items="matchesChart" />
                </section>

                <section class="card">
                    <h2 class="card__title">Pendaftar baru 7 hari terakhir</h2>
                    <p class="card__desc">Jumlah akun pemain baru per hari.</p>
                    <BarChart :items="usersChart" tone="red" />
                </section>
            </div>

            <div class="quick-links">
                <RouterLink v-for="link in links" :key="link.label" :to="link.to" class="quick-link">
                    <span aria-hidden="true">{{ link.icon }}</span>
                    {{ link.label }}
                </RouterLink>
            </div>
        </template>
    </AdminLayout>
</template>