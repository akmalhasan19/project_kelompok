import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import path from 'path';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.jsx',
            refresh: true,
        }),
        react(),
    ],
    resolve: {
        alias: {
            '@': path.resolve(import.meta.dirname, 'resources/js'),
        },
    },
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    const normalized = id.replace(/\\/g, '/');

                    if (!normalized.includes('/node_modules/')) {
                        return undefined;
                    }

                    if (
                        /\/node_modules\/(react|react-dom|scheduler)\//.test(
                            normalized,
                        )
                    ) {
                        return 'vendor-react';
                    }

                    if (normalized.includes('/node_modules/@inertiajs/')) {
                        return 'vendor-inertia';
                    }

                    if (normalized.includes('/node_modules/html5-qrcode/')) {
                        return 'vendor-qr-scanner';
                    }

                    if (normalized.includes('/node_modules/qrcode.react/')) {
                        return 'vendor-qr-render';
                    }

                    return undefined;
                },
            },
        },
    },
});
