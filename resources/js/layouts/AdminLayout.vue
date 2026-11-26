<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AdminSidebar from '@/components/admin/AdminSidebar.vue';
import BrandLogo from '@/components/common/BrandLogo.vue';

const route = useRoute();
const open = ref(false);

watch(() => route.fullPath, () => {
    open.value = false;
});
</script>

<template>
    <div class="admin-shell">
        <AdminSidebar :open="open" />
        <div v-if="open" class="admin-backdrop" @click="open = false"></div>

        <div class="admin-main">
            <header class="admin-topbar">
                <button type="button" class="admin-burger" aria-label="Buka menu" :aria-expanded="open" @click="open = !open">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                <span class="brand"><BrandLogo /></span>
            </header>

            <main class="admin-content">
                <slot />
            </main>
        </div>
    </div>
</template>