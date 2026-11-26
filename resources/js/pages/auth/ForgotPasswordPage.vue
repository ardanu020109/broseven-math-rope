<script setup>
import { ref } from 'vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import FormInput from '@/components/common/FormInput.vue';
import { forgotPassword } from '@/services/authService';
import { useApiErrors } from '@/composables/useApiErrors';

const { errors, message, reset, capture } = useApiErrors();

const email = ref('');
const loading = ref(false);
const successMessage = ref('');

async function submit() {
    reset();
    successMessage.value = '';
    loading.value = true;

    try {
        const response = await forgotPassword({ email: email.value });
        successMessage.value = response.message;
    } catch (error) {
        capture(error);
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <AuthLayout title="Lupa password?" subtitle="Masukkan emailmu dan kami kirim tautan untuk membuat password baru.">
        <form class="form" novalidate @submit.prevent="submit">
            <div v-if="message" class="alert alert--error" role="alert">{{ message }}</div>
            <div v-if="successMessage" class="alert alert--success" role="status">{{ successMessage }}</div>

            <FormInput
                v-model="email"
                label="Email"
                type="email"
                name="email"
                autocomplete="email"
                placeholder="email@contoh.com"
                :error="errors.email"
                required
            />

            <button type="submit" class="btn btn--primary btn--block" :class="{ 'btn--loading': loading }" :disabled="loading">
                Kirim tautan reset
            </button>
        </form>

        <template #footer>
            Ingat passwordmu?
            <RouterLink :to="{ name: 'login' }" class="link">Kembali ke login</RouterLink>
        </template>
    </AuthLayout>
</template>