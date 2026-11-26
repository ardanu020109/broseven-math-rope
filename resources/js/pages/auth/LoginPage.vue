<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AuthLayout from '@/layouts/AuthLayout.vue';
import FormInput from '@/components/common/FormInput.vue';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import { useApiErrors } from '@/composables/useApiErrors';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const toast = useToastStore();
const { errors, message, reset, capture } = useApiErrors();

const form = reactive({ login: '', password: '', remember: false });
const loading = ref(false);

function safeRedirect(target) {
    return typeof target === 'string' && target.startsWith('/') && !target.startsWith('//')
        ? target
        : null;
}

async function submit() {
    reset();
    loading.value = true;

    try {
        const user = await auth.login({ ...form });
        toast.success(`Selamat datang, ${user.name}!`);
        await router.replace(safeRedirect(route.query.redirect) ?? auth.homeRoute);
    } catch (error) {
        capture(error);
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <AuthLayout title="Masuk ke arena" subtitle="Login untuk lanjut bermain dan melihat statistikmu.">
        <form class="form" novalidate @submit.prevent="submit">
            <div v-if="message" class="alert alert--error" role="alert">{{ message }}</div>

            <FormInput
                v-model="form.login"
                label="Email atau username"
                name="login"
                autocomplete="username"
                placeholder="email@contoh.com"
                :error="errors.login"
                required
            />

            <FormInput
                v-model="form.password"
                label="Password"
                type="password"
                name="password"
                autocomplete="current-password"
                placeholder="Password kamu"
                :error="errors.password"
                required
            />

            <div class="form__row">
                <label class="check">
                    <input v-model="form.remember" type="checkbox">
                    Ingat saya
                </label>
                <RouterLink :to="{ name: 'forgot-password' }" class="link">Lupa password?</RouterLink>
            </div>

            <button type="submit" class="btn btn--primary btn--block" :class="{ 'btn--loading': loading }" :disabled="loading">
                Login
            </button>
        </form>

        <template #footer>
            Belum punya akun?
            <RouterLink :to="{ name: 'register' }" class="link">Daftar sekarang</RouterLink>
        </template>
    </AuthLayout>
</template>