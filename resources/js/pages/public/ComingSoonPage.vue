<script setup>
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps({
    title: { type: String, default: 'Segera Hadir' },
});
</script>

<template>
    <PublicLayout>
        <section class="placeholder-section">
            <div class="container">
                <h2>{{ title }}</h2>
                <p>Halaman ini akan dibuat pada fase berikutnya.</p>
                <RouterLink :to="{ name: 'home' }" class="btn btn--primary" style="margin-top: 1.5rem;">
                    Kembali ke Beranda
                </RouterLink>
            </div>
        </section>
    </PublicLayout>
</template>