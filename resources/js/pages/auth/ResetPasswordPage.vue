<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AuthLayout from '@/layouts/AuthLayout.vue';
import FormInput from '@/components/common/FormInput.vue';
import { resetPassword } from '@/services/authService';
import { useToastStore } from '@/stores/toast';
import { useApiErrors } from '@/composables/useApiErrors';

const route = useRoute();
const router = useRouter();
const toast = useToastStore();
const { errors, message, reset, capture } = useApiErrors();

const form = reactive({
    email: typeof route.query.email === 'string' ? route.query.email : '',
    password: '',
    password_confirmation: '',
});
const loading = ref(false);

async function submit() {
    reset();
    loading.value = true;

    try {
        const response = await resetPassword({ ...form, token: route.params.token });
        toast.success(response.message);
        await router.replace({ name: 'login' });
    } catch (error) {
        capture(error);
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <AuthLayout title="Buat password baru" subtitle="Pilih password baru yang kuat untuk akunmu.">
        <form class="form" novalidate @submit.prevent="submit">
            <div v-if="message" class="alert alert--error" role="alert">{{ message }}</div>

            <FormInput
                v-model="form.email"
                label="Email"
                type="email"
                name="email"
                autocomplete="email"
                :error="errors.email"
                required
            />

            <FormInput
                v-model="form.password"
                label="Password baru"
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
                label="Konfirmasi password baru"
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                placeholder="Ulangi password baru"
                :error="errors.password_confirmation"
                required
            />

            <button type="submit" class="btn btn--primary btn--block" :class="{ 'btn--loading': loading }" :disabled="loading">
                Simpan password baru
            </button>
        </form>

        <template #footer>
            <RouterLink :to="{ name: 'login' }" class="link">Kembali ke login</RouterLink>
        </template>
    </AuthLayout>
</template>