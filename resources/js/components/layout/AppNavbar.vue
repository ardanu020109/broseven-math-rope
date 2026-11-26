<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const route = useRoute();
const auth = useAuthStore();
const isOpen = ref(false);
const isScrolled = ref(false);

const links = [
    { label: 'Beranda', to: { name: 'home', hash: '#beranda' } },
    { label: 'Tentang Game', to: { name: 'home', hash: '#tentang' } },
    { label: 'Cara Bermain', to: { name: 'home', hash: '#cara-bermain' } },
    { label: 'FAQ', to: { name: 'home', hash: '#faq' } },
];

function onScroll() {
    isScrolled.value = window.scrollY > 8;
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        isOpen.value = false;
    }
}

onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    window.removeEventListener('keydown', onKeydown);
});

watch(() => route.fullPath, () => {
    isOpen.value = false;
});
</script>

<template>
    <header class="navbar" :class="{ 'navbar--scrolled': isScrolled }">
        <div class="container navbar__inner">
            <RouterLink :to="{ name: 'home', hash: '#beranda' }" class="brand" aria-label="BroSeven! Math Rope">
                <span class="brand__mark" aria-hidden="true">7</span>
                <span class="brand__text">BroSeven<span>!</span> Math Rope</span>
            </RouterLink>

            <button
                type="button"
                class="navbar__toggle"
                :class="{ 'navbar__toggle--open': isOpen }"
                :aria-expanded="isOpen"
                aria-controls="navbar-panel"
                aria-label="Buka atau tutup menu"
                @click="isOpen = !isOpen"
            >
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav id="navbar-panel" class="navbar__panel scroll-dark" :class="{ 'navbar__panel--open': isOpen }" aria-label="Navigasi utama">
                <ul class="navbar__links">
                    <li v-for="link in links" :key="link.label">
                        <RouterLink :to="link.to" class="navbar__link">{{ link.label }}</RouterLink>
                    </li>
                </ul>

                <div class="navbar__actions">
                    <template v-if="auth.isAuthenticated">
                        <RouterLink :to="auth.homeRoute" class="btn btn--danger btn--sm">Buka Dashboard</RouterLink>
                    </template>
                    <template v-else>
                        <RouterLink :to="{ name: 'login' }" class="btn btn--ghost btn--sm">Login</RouterLink>
                        <RouterLink :to="{ name: 'register' }" class="btn btn--danger btn--sm">Daftar</RouterLink>
                    </template>
                </div>
            </nav>
        </div>
    </header>
</template>