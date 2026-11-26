<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import UserAvatar from '@/components/common/UserAvatar.vue';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const props = defineProps({
    area: { type: String, default: 'user' },
});

const router = useRouter();
const auth = useAuthStore();
const toast = useToastStore();
const loggingOut = ref(false);

const isAdmin = computed(() => props.area === 'admin');

const links = computed(() =>
    isAdmin.value
        ? [
            { label: 'Dashboard', to: { name: 'admin.dashboard' } },
            { label: 'Akun', to: { name: 'admin.account' } },
        ]
        : [
            { label: 'Dashboard', to: { name: 'dashboard' } },
            { label: 'Akun', to: { name: 'account' } },
        ],
);

async function logout() {
    loggingOut.value = true;
    await auth.logout();
    toast.success('Anda telah keluar.');
    loggingOut.value = false;
    await router.replace({ name: 'home' });
}
</script>

<template>
    <header class="topbar">
        <div class="container topbar__inner">
            <RouterLink :to="links[0].to" class="brand" aria-label="BroSeven! Math Rope">
                <span class="brand__mark" aria-hidden="true">7</span>
                <span class="brand__text">BroSeven<span>!</span> Math Rope</span>
            </RouterLink>

            <nav class="topbar__nav" aria-label="Navigasi aplikasi">
                <RouterLink v-for="link in links" :key="link.label" :to="link.to" class="topbar__link">
                    {{ link.label }}
                </RouterLink>
            </nav>

            <div class="topbar__user">
                <UserAvatar :user="auth.user" :size="40" />
                <div class="topbar__text">
                    <div class="topbar__name">{{ auth.user?.name }}</div>
                    <div class="topbar__role">{{ auth.user?.role_label }}</div>
                </div>
                <button
                    type="button"
                    class="btn btn--ghost btn--sm"
                    :class="{ 'btn--loading': loggingOut }"
                    :disabled="loggingOut"
                    @click="logout"
                >
                    Keluar
                </button>
            </div>
        </div>
    </header>
</template>