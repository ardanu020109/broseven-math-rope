<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import AppModal from '@/components/common/AppModal.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import DateField from '@/components/common/DateField.vue';
import FormInput from '@/components/common/FormInput.vue';
import FormSelect from '@/components/common/FormSelect.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import Pagination from '@/components/common/Pagination.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import { getUser, getUsers, setUserStatus } from '@/services/adminService';
import { formatDate, formatDateTime, formatNumber } from '@/composables/useFormat';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const auth = useAuthStore();
const toast = useToastStore();

const statusOptions = [
    { value: 'all', label: 'Semua status' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Nonaktif' },
];

const filters = reactive({ search: '', status: 'all', registered_from: '', registered_to: '' });
const page = ref(1);
const users = ref([]);
const meta = ref(null);
const loading = ref(true);
const error = ref('');

let requestId = 0;
let searchTimer = null;

async function load() {
    const current = ++requestId;
    loading.value = true;
    error.value = '';

    try {
        const params = { page: page.value, per_page: 10 };

        Object.entries(filters).forEach(([key, value]) => {
            if (value !== '' && !(key === 'status' && value === 'all')) {
                params[key] = value;
            }
        });

        const response = await getUsers(params);

        if (current !== requestId) {
            return;
        }

        users.value = response.data;
        meta.value = response.meta;
    } catch (e) {
        if (current === requestId) {
            error.value = e.response?.data?.message ?? 'Gagal memuat daftar pengguna.';
        }
    } finally {
        if (current === requestId) {
            loading.value = false;
        }
    }
}

watch(() => filters.search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        page.value = 1;
        load();
    }, 400);
});

watch(() => [filters.status, filters.registered_from, filters.registered_to], () => {
    page.value = 1;
    load();
});

onMounted(load);
onBeforeUnmount(() => clearTimeout(searchTimer));

function goTo(target) {
    page.value = target;
    load();
}

function resetFilters() {
    Object.assign(filters, { search: '', status: 'all', registered_from: '', registered_to: '' });
}

const hasFilters = computed(
    () => filters.search !== '' || filters.status !== 'all' || filters.registered_from !== '' || filters.registered_to !== '',
);

/* ----- Detail & status ----- */
const selected = ref(null);
const detailOpen = ref(false);
const detailLoading = ref(false);
const confirmOpen = ref(false);
const toggling = ref(false);

const canToggle = computed(
    () => selected.value && !selected.value.is_super_admin && selected.value.id !== auth.user?.id,
);

async function openDetail(user) {
    selected.value = user;
    detailOpen.value = true;
    detailLoading.value = true;

    try {
        selected.value = (await getUser(user.id)).data;
    } catch {
        toast.error('Gagal memuat detail pengguna.');
    } finally {
        detailLoading.value = false;
    }
}

async function toggleStatus() {
    const target = selected.value;
    toggling.value = true;

    try {
        const response = await setUserStatus(target.id, !target.is_active);
        selected.value = response.data;

        const index = users.value.findIndex((u) => u.id === target.id);

        if (index !== -1) {
            users.value[index] = { ...users.value[index], ...response.data };
        }

        toast.success(response.message);
    } catch (e) {
        toast.error(e.response?.data?.message ?? 'Gagal mengubah status akun.');
    } finally {
        confirmOpen.value = false;
        toggling.value = false;
    }
}
</script>

<template>
    <AdminLayout>
        <div class="page-head">
            <h1>Manajemen Pengguna</h1>
            <p>Cari, lihat detail, serta aktifkan atau nonaktifkan akun.</p>
        </div>

        <div class="toolbar">
            <FormInput v-model="filters.search" label="Cari" name="search" placeholder="Nama, username, atau email" />
            <FormSelect v-model="filters.status" label="Status" :options="statusOptions" />
            <DateField v-model="filters.registered_from" label="Terdaftar dari" name="registered_from" :max="filters.registered_to" />
            <DateField v-model="filters.registered_to" label="Sampai" name="registered_to" align="end" :min="filters.registered_from" />
            <button type="button" class="btn btn--outline btn--sm" :disabled="!hasFilters" @click="resetFilters">Reset</button>
        </div>

        <div v-if="error" class="alert alert--error" role="alert">
            {{ error }}
            <button type="button" class="link" @click="load">Coba lagi</button>
        </div>

        <LoadingSpinner v-if="loading && !users.length" />

        <template v-else>
            <div v-if="users.length" class="table-wrap scroll-thin" :style="{ opacity: loading ? 0.6 : 1 }">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Terdaftar</th>
                            <th class="table__actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="user in users" :key="user.id">
                            <td>
                                <div class="user-cell">
                                    <UserAvatar :user="user" :size="40" />
                                    <div>
                                        <div class="user-cell__name">{{ user.name }}</div>
                                        <div class="user-cell__sub">
                                            @{{ user.username ?? '-' }}
                                            <span v-if="user.is_super_admin"> Â· Super Admin</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ user.email }}</td>
                            <td>
                                <span class="badge" :class="user.is_active ? 'badge--success' : 'badge--danger'">
                                    {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>{{ formatDate(user.created_at) }}</td>
                            <td class="table__actions">
                                <button type="button" class="btn btn--outline btn--sm" @click="openDetail(user)">Detail</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EmptyState
                v-else-if="!error"
                title="Pengguna tidak ditemukan"
                description="Coba ubah kata kunci atau filter pencarian."
            >
                <button v-if="hasFilters" type="button" class="btn btn--primary btn--sm" @click="resetFilters">Reset filter</button>
            </EmptyState>

            <Pagination :meta="meta" @change="goTo" />
        </template>

        <AppModal v-model="detailOpen" title="Detail pengguna" size="lg">
            <template v-if="selected">
                <div class="detail-head">
                    <UserAvatar :user="selected" :size="72" />
                    <div>
                        <div class="user-cell__name" style="font-size: 1.25rem;">{{ selected.name }}</div>
                        <span class="badge" :class="selected.is_active ? 'badge--success' : 'badge--danger'">
                            {{ selected.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                </div>

                <div class="detail-grid">
                    <div class="detail"><div class="detail__label">Username</div><div class="detail__value">@{{ selected.username ?? '-' }}</div></div>
                    <div class="detail"><div class="detail__label">Email</div><div class="detail__value">{{ selected.email }}</div></div>
                    <div class="detail"><div class="detail__label">Role</div><div class="detail__value">{{ selected.role_label }}</div></div>
                    <div class="detail"><div class="detail__label">Terdaftar</div><div class="detail__value">{{ formatDateTime(selected.created_at) }}</div></div>
                    <div class="detail"><div class="detail__label">Login terakhir</div><div class="detail__value">{{ formatDateTime(selected.last_login_at) }}</div></div>
                    <div class="detail"><div class="detail__label">Dinonaktifkan</div><div class="detail__value">{{ formatDateTime(selected.deactivated_at) }}</div></div>
                </div>

                <LoadingSpinner v-if="detailLoading" label="Memuat statistik..." />

                <div v-else-if="selected.statistics" class="detail-grid" style="margin-top: 0.75rem;">
                    <div class="detail"><div class="detail__label">Total pertandingan</div><div class="detail__value">{{ formatNumber(selected.statistics.total_matches) }}</div></div>
                    <div class="detail"><div class="detail__label">Menang / Kalah</div><div class="detail__value">{{ selected.statistics.wins }} / {{ selected.statistics.losses }}</div></div>
                    <div class="detail"><div class="detail__label">Win rate</div><div class="detail__value">{{ selected.statistics.win_rate }}%</div></div>
                    <div class="detail"><div class="detail__label">Terakhir bermain</div><div class="detail__value">{{ formatDateTime(selected.statistics.last_played_at) }}</div></div>
                </div>

                <p v-if="!canToggle" class="field__hint" style="margin-top: 1rem;">
                    Akun Super Admin dan akun Anda sendiri tidak dapat dinonaktifkan dari sini.
                </p>
            </template>

            <template #footer>
                <button type="button" class="btn btn--outline btn--sm" @click="detailOpen = false">Tutup</button>
                <button
                    v-if="selected && canToggle"
                    type="button"
                    class="btn btn--sm"
                    :class="selected.is_active ? 'btn--danger' : 'btn--primary'"
                    @click="confirmOpen = true"
                >
                    {{ selected.is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}
                </button>
            </template>
        </AppModal>

        <ConfirmDialog
            v-model="confirmOpen"
            :title="selected?.is_active ? 'Nonaktifkan akun?' : 'Aktifkan akun?'"
            :message="selected?.is_active
                ? `${selected?.name} akan langsung keluar dari semua sesi, dikeluarkan dari room atau pertandingan yang sedang berjalan, dan tidak bisa login sampai diaktifkan kembali.`
                : `${selected?.name} akan dapat login dan bermain kembali.`"
            :confirm-text="selected?.is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan'"
            :danger="selected?.is_active"
            :loading="toggling"
            @confirm="toggleStatus"
        />
    </AdminLayout>
</template>