<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});

const chips = ['12 \u00D7 8', '36 \u00F7 4', '15 + 8', '20 \u2212 7'];
</script>

<template>
    <div class="auth">
        <aside class="auth__aside scroll-dark">
            <RouterLink :to="{ name: 'home' }" class="brand" aria-label="Kembali ke beranda">
                <span class="brand__mark" aria-hidden="true">7</span>
                <span class="brand__text">BroSeven<span>!</span> Math Rope</span>
            </RouterLink>

            <div>
                <h2 class="auth__headline">Think Fast.<br>Pull Hard.<br>Win Together!</h2>
                <p class="auth__sub">
                    Adu cepat berhitung dalam arena tarik tambang matematika realtime.
                </p>

                <div class="auth__arena" aria-hidden="true">
                    <span v-for="chip in chips" :key="chip" class="arena__chip">{{ chip }}</span>
                    <div class="arena__rope"></div>
                    <div class="arena__knot"></div>
                    <div class="arena__player arena__player--left">A</div>
                    <div class="arena__player arena__player--right">B</div>
                </div>
            </div>

            <p class="auth__copy">&copy; BroSeven! Math Rope</p>
        </aside>

        <main class="auth__main">
            <div class="auth-card">
                <RouterLink :to="{ name: 'home' }" class="brand auth__mobile-brand" aria-label="Kembali ke beranda">
                    <span class="brand__mark" aria-hidden="true">7</span>
                    <span class="brand__text">BroSeven<span>!</span> Math Rope</span>
                </RouterLink>

                <header class="auth-card__head">
                    <h1>{{ title }}</h1>
                    <p v-if="subtitle">{{ subtitle }}</p>
                </header>

                <slot />

                <footer class="auth-card__foot">
                    <slot name="footer" />
                </footer>
            </div>
        </main>
    </div>
</template>