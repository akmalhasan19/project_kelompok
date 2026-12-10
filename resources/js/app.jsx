import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'CampusSpace';
const AUTH_CHANNEL = 'campusspace-auth';

/**
 * Beri tahu tab lain (mis. halaman "verifikasi email" yang masih terbuka)
 * bahwa akun ini sudah terverifikasi, supaya tab tersebut bisa langsung
 * dialihkan ke dasbor.
 */
function broadcastEmailVerified(page) {
    const verifiedAt = page?.props?.auth?.user?.email_verified_at;

    if (!verifiedAt || typeof BroadcastChannel === 'undefined') {
        return;
    }

    const channel = new BroadcastChannel(AUTH_CHANNEL);
    channel.postMessage({ type: 'email-verified' });
    channel.close();
}

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        broadcastEmailVerified(props.initialPage);

        router.on('success', (event) =>
            broadcastEmailVerified(event.detail.page),
        );

        const root = createRoot(el);

        root.render(<App {...props} />);
    },
    progress: {
        color: '#1D4ED8',
    },
});
