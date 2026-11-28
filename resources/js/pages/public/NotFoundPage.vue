<script setup>
import PublicLayout from '@/layouts/PublicLayout.vue';
</script>

<template>
    <PublicLayout>
        <section class="not-found">
            <div class="container">
                <p class="not-found__code" aria-hidden="true">404</p>
                <h1>Halaman tidak ditemukan</h1>
                <p>Alamat yang kamu tuju tidak ada atau sudah dipindahkan.</p>
                <RouterLink :to="{ name: 'home' }" class="btn btn--primary">Kembali ke Beranda</RouterLink>
            </div>
        </section>
    </PublicLayout>
</template>