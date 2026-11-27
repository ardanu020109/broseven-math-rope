<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import BrandLogo from '@/components/common/BrandLogo.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

defineProps({
    open: { type: Boolean, default: false },
});

const router = useRouter();
const auth = useAuthStore();
const toast = useToastStore();
const loggingOut = ref(false);

const items = [
    {
        label: 'Dashboard',
        to: { name: 'admin.dashboard' },
        exact: true,
        icon: 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z',
    },
    {
        label: 'Pengguna',
        to: { name: 'admin.users' },
        icon: 'M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z',
    },
    {
        label: 'Statistik Game',
        to: { name: 'admin.game-stats' },
        icon: 'M5 9.2h3V19H5zM10.6 5h2.8v14h-2.8zm5.6 8H19v6h-2.8z',
    },
    {
        label: 'Pengaturan Website',
        to: { name: 'admin.settings' },
        icon: 'M3 17v2h6v-2H3zM3 5v2h10V5H3zm10 16v-2h8v-2h-8v-2h-2v6h2zM7 9v2H3v2h4v2h2V9H7zm14 4v-2H11v2h10zm-6-4h2V7h4V5h-4V3h-2v6z',
    },
    {
        label: 'FAQ',
        to: { name: 'admin.faqs' },
        icon: 'M11 18h2v-2h-2v2zm1-16C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm0-14c-2.21 0-4 1.79-4 4h2c0-1.1.9-2 2-2s2 .9 2 2c0 2-3 1.75-3 5h2c0-2.25 3-2.5 3-5 0-2.21-1.79-4-4-4z',
    },
    {
        label: 'Akun Saya',
        to: { name: 'admin.account' },
        icon: 'M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z',
    },
];

async function logout() {
    loggingOut.value = true;
    await auth.logout();
    toast.success('Anda telah keluar.');
    loggingOut.value = false;
    await router.replace({ name: 'home' });
}
</script>

<template>
    <aside class="admin-sidebar scroll-dark" :class="{ 'admin-sidebar--open': open }" aria-label="Navigasi admin">
        <RouterLink :to="{ name: 'admin.dashboard' }" class="brand admin-sidebar__brand" aria-label="Dashboard admin">
            <BrandLogo />
        </RouterLink>

        <nav class="admin-nav">
            <RouterLink
                v-for="item in items"
                :key="item.label"
                :to="item.to"
                class="admin-nav__link"
                :active-class="item.exact ? '' : 'is-active'"
                exact-active-class="is-active"
            >
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path :d="item.icon" /></svg>
                {{ item.label }}
            </RouterLink>
        </nav>

        <div class="admin-sidebar__foot">
            <div class="admin-sidebar__user">
                <UserAvatar :user="auth.user" :size="40" />
                <div>
                    <div class="admin-sidebar__name">{{ auth.user?.name }}</div>
                    <div class="admin-sidebar__role">{{ auth.user?.role_label }}</div>
                </div>
            </div>
            <a href="/" target="_blank" rel="noopener" class="btn btn--ghost btn--sm btn--block">Lihat Landing Page</a>
            <button
                type="button"
                class="btn btn--danger btn--sm btn--block"
                :class="{ 'btn--loading': loggingOut }"
                :disabled="loggingOut"
                @click="logout"
            >
                Keluar
            </button>
        </div>
    </aside>
</template>