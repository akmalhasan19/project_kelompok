import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: [
                    '"Plus Jakarta Sans"',
                    'system-ui',
                    '-apple-system',
                    'BlinkMacSystemFont',
                    '"Segoe UI"',
                    'Roboto',
                    ...defaultTheme.fontFamily.sans,
                ],
                display: [
                    '"Plus Jakarta Sans"',
                    'system-ui',
                    ...defaultTheme.fontFamily.sans,
                ],
                script: ['"Caveat"', 'cursive'],
            },
            colors: {
                brand: {
                    DEFAULT: '#1D4ED8',
                    dark: '#1E40AF',
                    accent: '#0F766E',
                },
                surface: {
                    bg: '#F8FAFC',
                    DEFAULT: '#FFFFFF',
                    border: '#E2E8F0',
                },
                ink: {
                    DEFAULT: '#0F172A',
                    secondary: '#475569',
                },
                semantic: {
                    success: '#15803D',
                    warning: '#B45309',
                    danger: '#B91C1C',
                    info: '#1D4ED8',
                },
            },
            borderRadius: {
                tokenSm: '6px',
                tokenMd: '10px',
                tokenLg: '16px',
                tokenXl: '24px',
            },
            boxShadow: {
                tokenSm: '0 1px 2px rgba(15, 23, 42, 0.08)',
                tokenMd: '0 8px 24px rgba(15, 23, 42, 0.08)',
            },
        },
    },

    plugins: [forms],
};
