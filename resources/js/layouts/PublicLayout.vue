<script setup>
import AppNavbar from '@/components/layout/AppNavbar.vue';
import AppFooter from '@/components/layout/AppFooter.vue';
</script>

<template>
    <div class="public-layout">
        <AppNavbar />
        <main class="public-main">
            <slot />
        </main>
        <AppFooter />
    </div>
</template>