<script setup>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
</script>

<template>
    <AdminLayout>
        <section class="welcome">
            <div>
                <h1>Halo, {{ auth.user?.name }}!</h1>
                <p>Panel Super Admin BroSeven! Math Rope.</p>
            </div>
        </section>

        <section class="card page-note">
            <h2 class="card__title">Dashboard Super Admin</h2>
            <p class="card__desc">
                Statistik, manajemen pengguna, dan pengaturan website akan dibuat pada Fase 5.
            </p>
            <RouterLink :to="{ name: 'admin.account' }" class="btn btn--primary btn--sm">Buka pengaturan akun</RouterLink>
        </section>
    </AdminLayout>
</template>