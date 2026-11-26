import axios from 'axios';

const http = axios.create({
    baseURL: '/api',
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

http.interceptors.response.use(
    (response) => response,
    (error) => {
        const status = error.response?.status;
        const code = error.response?.data?.code;
        const url = error.config?.url ?? '';
        const isAuthCall = ['/login', '/register', '/user'].includes(url);

        if (!isAuthCall) {
            if (code === 'account_deactivated') {
                window.dispatchEvent(new CustomEvent('auth:deactivated'));
            } else if (status === 401) {
                window.dispatchEvent(new CustomEvent('auth:expired'));
            }
        }

        return Promise.reject(error);
    },
);

export default http;