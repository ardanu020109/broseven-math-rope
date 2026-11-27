import http from './http';

let echo = null;
let pending = null;

/** Token CSRF segar dari sesi saat ini (meta tag bisa basi setelah logout/login tanpa reload). */
async function freshCsrfToken() {
    try {
        const { data } = await http.get('/csrf-token');
        document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', data.token);

        return data.token;
    } catch {
        return null;
    }
}

export function connectEcho() {
    if (echo) {
        return Promise.resolve(echo);
    }

    if (!pending) {
        pending = (async () => {
            const [{ default: Echo }, { default: Pusher }, token] = await Promise.all([
                import('laravel-echo'),
                import('pusher-js'),
                freshCsrfToken(),
            ]);

            window.Pusher = Pusher;

            echo = new Echo({
                broadcaster: 'reverb',
                key: import.meta.env.VITE_REVERB_APP_KEY,
                wsHost: import.meta.env.VITE_REVERB_HOST,
                wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
                wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
                forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
                enabledTransports: ['ws', 'wss'],
                csrfToken: token,
            });

            return echo;
        })().catch((error) => {
            pending = null;
            throw error;
        });
    }

    return pending;
}

/** Wajib dipanggil saat logout atau ganti akun agar socket lama tidak terpakai. */
export function destroyEcho() {
    if (echo) {
        try {
            echo.disconnect();
        } catch {
            // abaikan
        }
    }

    echo = null;
    pending = null;
}