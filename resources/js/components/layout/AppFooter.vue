<script setup>
const year = new Date().getFullYear();
</script>

<template>
    <footer class="footer">
        <div class="container">
            <div class="footer__grid">
                <div>
                    <RouterLink :to="{ name: 'home', hash: '#beranda' }" class="brand">
                        <span class="brand__mark" aria-hidden="true">7</span>
                        <span class="brand__text">BroSeven<span>!</span> Math Rope</span>
                    </RouterLink>
                    <p class="footer__tagline">Think Fast. Pull Hard. Win Together!</p>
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

            <p class="footer__bottom">&copy; {{ year }} BroSeven! Math Rope. Semua hak dilindungi.</p>
        </div>
    </footer>
</template>