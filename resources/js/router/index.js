import { createRouter, createWebHistory } from 'vue-router';

const routes = [
    {
        path: '/',
        name: 'home',
        component: () => import('@/pages/public/HomePage.vue'),
    },
    {
        path: '/login',
        name: 'login',
        component: () => import('@/pages/public/ComingSoonPage.vue'),
        props: { title: 'Login' },
    },
    {
        path: '/register',
        name: 'register',
        component: () => import('@/pages/public/ComingSoonPage.vue'),
        props: { title: 'Daftar' },
    },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: () => import('@/pages/public/ComingSoonPage.vue'),
        props: { title: 'Halaman tidak ditemukan' },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, savedPosition) {
        if (to.hash) {
            return { el: to.hash, top: 72, behavior: 'smooth' };
        }

        if (savedPosition) {
            return savedPosition;
        }

        return { top: 0 };
    },
});

export default router;