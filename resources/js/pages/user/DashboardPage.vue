<script setup>
import UserLayout from '@/layouts/UserLayout.vue';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
</script>

<template>
    <UserLayout>
        <section class="welcome">
            <div>
                <h1>Halo, {{ auth.user?.name }}!</h1>
                <p>Siap menarik tali kemenangan?</p>
            </div>
        </section>

        <section class="card page-note">
            <h2 class="card__title">Dashboard game</h2>
            <p class="card__desc">
                Arena, setup game, room multiplayer, statistik, dan leaderboard akan dibuat pada fase berikutnya.
                Untuk sekarang, autentikasi dan pengaturan akunmu sudah aktif.
            </p>
            <RouterLink :to="{ name: 'account' }" class="btn btn--primary btn--sm">Buka pengaturan akun</RouterLink>
        </section>
    </UserLayout>
</template>