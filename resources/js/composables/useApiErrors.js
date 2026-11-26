import { ref } from 'vue';

export function useApiErrors() {
    const errors = ref({});
    const message = ref('');

    function reset() {
        errors.value = {};
        message.value = '';
    }

    function capture(error) {
        reset();

        const data = error?.response?.data;

        if (data?.errors) {
            errors.value = Object.fromEntries(
                Object.entries(data.errors).map(([field, value]) => [
                    field,
                    Array.isArray(value) ? value[0] : value,
                ]),
            );

            return;
        }

        message.value = data?.message ?? 'Terjadi kesalahan. Coba lagi beberapa saat lagi.';
    }

    return { errors, message, reset, capture };
}