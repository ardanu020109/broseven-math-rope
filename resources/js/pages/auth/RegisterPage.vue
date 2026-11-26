<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AuthLayout from '@/layouts/AuthLayout.vue';
import FormInput from '@/components/common/FormInput.vue';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import { useApiErrors } from '@/composables/useApiErrors';

const router = useRouter();
const auth = useAuthStore();
const toast = useToastStore();
const { errors, message, reset, capture } = useApiErrors();

const form = reactive({
    name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
});
const loading = ref(false);

async function submit() {
    reset();
    loading.value = true;

    try {
        const user = await auth.register({ ...form });
        toast.success(`Akun dibuat. Selamat datang, ${user.name}!`);
        await router.replace(auth.homeRoute);
    } catch (error) {
        capture(error);
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <AuthLayout title="Buat akun baru" subtitle="Gratis. Dalam semenit kamu sudah bisa masuk arena.">
        <form class="form" novalidate @submit.prevent="submit">
            <div v-if="message" class="alert alert--error" role="alert">{{ message }}</div>

            <FormInput
                v-model="form.name"
                label="Nama lengkap"
                name="name"
                autocomplete="name"
                placeholder="Nama kamu"
                :error="errors.name"
                required
            />

            <FormInput
                v-model="form.username"
                label="Username"
                name="username"
                autocomplete="username"
                placeholder="contoh: rope_master"
                hint="3-30 karakter: huruf, angka, strip, atau garis bawah."
                :error="errors.username"
                required
            />

            <FormInput
                v-model="form.email"
                label="Email"
                type="email"
                name="email"
                autocomplete="email"
                placeholder="email@contoh.com"
                :error="errors.email"
                required
            />

            <FormInput
                v-model="form.password"
                label="Password"
                type="password"
                name="password"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                hint="Minimal 8 karakter, mengandung huruf dan angka."
                :error="errors.password"
                required
            />

            <FormInput
                v-model="form.password_confirmation"
                label="Konfirmasi password"
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                placeholder="Ulangi password"
                :error="errors.password_confirmation"
                required
            />

            <button type="submit" class="btn btn--danger btn--block" :class="{ 'btn--loading': loading }" :disabled="loading">
                Daftar
            </button>
        </form>

        <template #footer>
            Sudah punya akun?
            <RouterLink :to="{ name: 'login' }" class="link">Login</RouterLink>
        </template>
    </AuthLayout>
</template>