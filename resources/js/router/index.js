import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const routes = [
    {
        path: '/room/:code/play',
        name: 'game',
        component: () => import('@/pages/user/GamePage.vue'),
        meta: { requiresAuth: true, role: 'user' },
    },
    {
        path: '/room/:code',
        name: 'room',
        component: () => import('@/pages/user/RoomPage.vue'),
        meta: { requiresAuth: true, role: 'user' },
    },
    {
        path: '/',
        name: 'home',
        component: () => import('@/pages/public/HomePage.vue'),
    },
    {
        path: '/login',
        name: 'login',
        component: () => import('@/pages/auth/LoginPage.vue'),
        meta: { guestOnly: true },
    },
    {
        path: '/register',
        name: 'register',
        component: () => import('@/pages/auth/RegisterPage.vue'),
        meta: { guestOnly: true },
    },
    {
        path: '/forgot-password',
        name: 'forgot-password',
        component: () => import('@/pages/auth/ForgotPasswordPage.vue'),
        meta: { guestOnly: true },
    },
    {
        path: '/reset-password/:token',
        name: 'reset-password',
        component: () => import('@/pages/auth/ResetPasswordPage.vue'),
    },
    {
        path: '/dashboard',
        name: 'dashboard',
        component: () => import('@/pages/user/DashboardPage.vue'),
        meta: { requiresAuth: true, role: 'user' },
    },
    {
        path: '/history',
        name: 'history',
        component: () => import('@/pages/user/HistoryPage.vue'),
        meta: { requiresAuth: true, role: 'user' },
    },
    {
        path: '/leaderboard',
        name: 'leaderboard',
        component: () => import('@/pages/user/LeaderboardPage.vue'),
        meta: { requiresAuth: true, role: 'user' },
    },
    {
        path: '/account',
        name: 'account',
        component: () => import('@/pages/user/AccountPage.vue'),
        props: { area: 'user' },
        meta: { requiresAuth: true, role: 'user' },
    },
    {
        path: '/admin',
        name: 'admin.dashboard',
        component: () => import('@/pages/admin/AdminDashboardPage.vue'),
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/admin/users',
        name: 'admin.users',
        component: () => import('@/pages/admin/AdminUsersPage.vue'),
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/admin/game-stats',
        name: 'admin.game-stats',
        component: () => import('@/pages/admin/AdminGameStatsPage.vue'),
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/admin/settings',
        name: 'admin.settings',
        component: () => import('@/pages/admin/AdminSettingsPage.vue'),
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/admin/faqs',
        name: 'admin.faqs',
        component: () => import('@/pages/admin/AdminFaqPage.vue'),
        meta: { requiresAuth: true, role: 'super_admin' },
    },
    {
        path: '/admin/account',
        name: 'admin.account',
        component: () => import('@/pages/user/AccountPage.vue'),
        props: { area: 'admin' },
        meta: { requiresAuth: true, role: 'super_admin' },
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

router.beforeEach(async (to) => {
    const auth = useAuthStore();
    await auth.init();

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.guestOnly && auth.isAuthenticated) {
        return auth.homeRoute;
    }

    if (to.meta.role === 'super_admin' && !auth.isSuperAdmin) {
        return auth.homeRoute;
    }

    if (to.meta.role === 'user' && auth.isSuperAdmin) {
        return auth.homeRoute;
    }

    return true;
});

export default router;