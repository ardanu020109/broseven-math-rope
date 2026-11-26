import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import * as api from '@/services/authService';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const ready = ref(false);
    let initPromise = null;

    const isAuthenticated = computed(() => user.value !== null);
    const isSuperAdmin = computed(() => user.value?.is_super_admin === true);
    const homeRoute = computed(() =>
        isSuperAdmin.value ? { name: 'admin.dashboard' } : { name: 'dashboard' },
    );

    function init() {
        if (!initPromise) {
            initPromise = api
                .fetchUser()
                .then((response) => {
                    user.value = response.data;
                })
                .catch(() => {
                    user.value = null;
                })
                .finally(() => {
                    ready.value = true;
                });
        }

        return initPromise;
    }

    function setUser(value) {
        user.value = value;
    }

    function clear() {
        user.value = null;
    }

    async function login(payload) {
        const response = await api.login(payload);
        user.value = response.data;

        return user.value;
    }

    async function register(payload) {
        const response = await api.register(payload);
        user.value = response.data;

        return user.value;
    }

    async function logout() {
        try {
            await api.logout();
        } catch {
            // Sesi mungkin sudah berakhir; tetap bersihkan state lokal.
        } finally {
            user.value = null;
        }
    }

    return {
        user,
        ready,
        isAuthenticated,
        isSuperAdmin,
        homeRoute,
        init,
        setUser,
        clear,
        login,
        register,
        logout,
    };
});