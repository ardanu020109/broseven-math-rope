<script setup>
import AppTopbar from '@/components/layout/AppTopbar.vue';
</script>

<template>
    <div class="app-shell">
        <AppTopbar area="user" />
        <main class="app-main">
            <div class="container">
                <slot />
            </div>
        </main>
    </div>
</template>