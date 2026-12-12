import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'CampusSpace';
const AUTH_CHANNEL = 'campusspace-auth';
const MUTATION_METHODS = new Set(['post', 'put', 'patch', 'delete']);
const pageModules = import.meta.glob('./Pages/**/*.jsx');

let hasBroadcastVerified = false;
let pendingMutation = false;
let lastAuthKey = null;

function getAuthKey(page) {
    const user = page?.props?.auth?.user;

    if (!user) {
        return 'guest';
    }

    return `${user.id}:${Boolean(user.email_verified_at)}`;
}

/**
 * Beri tahu tab lain (mis. halaman "verifikasi email" yang masih terbuka)
 * bahwa akun ini sudah terverifikasi, supaya tab tersebut bisa langsung
 * dialihkan ke dasbor. Hanya dibroadcast sekali per sesi verifikasi agar
 * tidak membuka/menutup BroadcastChannel di setiap navigasi.
 */
function broadcastEmailVerified(page) {
    const verifiedAt = page?.props?.auth?.user?.email_verified_at;

    if (!verifiedAt) {
        hasBroadcastVerified = false;
        return;
    }

    if (hasBroadcastVerified || typeof BroadcastChannel === 'undefined') {
        return;
    }

    hasBroadcastVerified = true;
    router.flushAll();
    const channel = new BroadcastChannel(AUTH_CHANNEL);
    channel.postMessage({ type: 'email-verified' });
    channel.close();
}

function registerCacheInvalidation(initialPage) {
    lastAuthKey = getAuthKey(initialPage);

    router.on('before', (event) => {
        const method = String(
            event.detail.visit?.method ?? 'get',
        ).toLowerCase();
        pendingMutation = MUTATION_METHODS.has(method);
    });

    router.on('beforeUpdate', (event) => {
        const nextPage = event.detail.page;
        const errors = nextPage?.props?.errors ?? {};
        const nextAuthKey = getAuthKey(nextPage);
        const authChanged = lastAuthKey !== null && nextAuthKey !== lastAuthKey;

        if (
            (pendingMutation && Object.keys(errors).length === 0) ||
            authChanged
        ) {
            router.flushAll();
        }
    });

    router.on('success', (event) => {
        const page = event.detail.page;
        const nextAuthKey = getAuthKey(page);
        const authChanged = lastAuthKey !== null && nextAuthKey !== lastAuthKey;

        if (pendingMutation || authChanged) {
            router.flushAll();
        }

        pendingMutation = false;
        lastAuthKey = nextAuthKey;
        broadcastEmailVerified(page);
    });

    router.on('finish', () => {
        pendingMutation = false;
    });

    if (typeof BroadcastChannel !== 'undefined') {
        const channel = new BroadcastChannel(AUTH_CHANNEL);
        channel.onmessage = (event) => {
            if (event.data?.type === 'email-verified') {
                router.flushAll();
            }
        };
    }
}

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => resolvePageComponent(`./Pages/${name}.jsx`, pageModules),
    setup({ el, App, props }) {
        broadcastEmailVerified(props.initialPage);
        registerCacheInvalidation(props.initialPage);

        const root = createRoot(el);

        root.render(<App {...props} />);
    },
    progress: {
        color: '#1D4ED8',
        delay: 150,
    },
});
