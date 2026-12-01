import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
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
                    'system-ui',
                    '-apple-system',
                    'BlinkMacSystemFont',
                    '"Segoe UI"',
                    'Roboto',
                    ...defaultTheme.fontFamily.sans,
                ],
            },
            colors: {
                brand: {
                    DEFAULT: '#1D4ED8',
                    dark: '#1E40AF',
                    accent: '#0F766E',
                },
            },
        },
    },

    plugins: [forms],
};
