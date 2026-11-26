<script setup>
import BrandLogo from '@/components/common/BrandLogo.vue';
import { useSiteStore } from '@/stores/site';

const site = useSiteStore();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="footer">
        <div class="container">
            <div class="footer__grid">
                <div>
                    <RouterLink :to="{ name: 'home', hash: '#beranda' }" class="brand" aria-label="Beranda">
                        <BrandLogo />
                    </RouterLink>
                    <p class="footer__tagline">{{ site.tagline }}</p>
                    <p v-if="site.contactEmail" class="footer__tagline">
                        <a :href="`mailto:${site.contactEmail}`">{{ site.contactEmail }}</a>
                    </p>
                </div>

                <div>
                    <h3 class="footer__title">Jelajahi</h3>
                    <ul class="footer__list">
                        <li><RouterLink :to="{ name: 'home', hash: '#tentang' }">Tentang Game</RouterLink></li>
                        <li><RouterLink :to="{ name: 'home', hash: '#cara-bermain' }">Cara Bermain</RouterLink></li>
                        <li><RouterLink :to="{ name: 'home', hash: '#faq' }">FAQ</RouterLink></li>
                    </ul>
                </div>

                <div>
                    <h3 class="footer__title">Akun</h3>
                    <ul class="footer__list">
                        <li><RouterLink :to="{ name: 'login' }">Login</RouterLink></li>
                        <li><RouterLink :to="{ name: 'register' }">Daftar</RouterLink></li>
                    </ul>
                </div>
            </div>

            <p class="footer__bottom">&copy; {{ year }} {{ site.name }}. Semua hak dilindungi.</p>
        </div>
    </footer>
</template>