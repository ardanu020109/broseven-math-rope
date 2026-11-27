import '../css/main.css';

import { createApp } from 'vue';
import { createPinia } from 'pinia';

import App from './App.vue';
import router from './router';
import { useAuthStore } from './stores/auth';
import { useSiteStore } from './stores/site';
import { useToastStore } from './stores/toast';
import { configureEcho } from '@laravel/echo-vue';

configureEcho({
    broadcaster: 'reverb',
});

const app = createApp(App);

app.use(createPinia());
app.use(router);

const auth = useAuthStore();
const site = useSiteStore();
const toast = useToastStore();

site.load();

window.addEventListener('auth:expired', () => {
    auth.clear();
    toast.warning('Sesi Anda berakhir. Silakan login kembali.');
    router.push({ name: 'login' });
});

window.addEventListener('auth:deactivated', () => {
    auth.clear();
    toast.error('Akun Anda telah dinonaktifkan.');
    router.push({ name: 'login' });
});

app.mount('#app');