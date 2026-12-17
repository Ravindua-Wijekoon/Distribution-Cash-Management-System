import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Brand accent (indigo/violet) — active states, buttons, links.
                primary: {
                    50: '#eef0ff',
                    100: '#e0e3ff',
                    200: '#c7cbfe',
                    300: '#a5a9fc',
                    400: '#8489f8',
                    500: '#6366f1',
                    600: '#5b57e8',
                    700: '#4c46cf',
                    800: '#3f3aa7',
                    900: '#373584',
                    950: '#211f4d',
                },
                // Theme-aware surfaces (paired with dark: variants in components).
                canvas: {
                    light: '#f5f6f9',
                    dark: '#0f1117',
                },
                surface: {
                    light: '#ffffff',
                    dark: '#181b22',
                    'dark-2': '#1f232c',
                },
                line: {
                    light: '#eceef2',
                    dark: '#272b34',
                },
            },
            boxShadow: {
                card: '0 1px 3px 0 rgba(17, 24, 39, 0.06), 0 1px 2px -1px rgba(17, 24, 39, 0.04)',
                'card-hover': '0 8px 24px -6px rgba(17, 24, 39, 0.12)',
            },
            borderRadius: {
                xl: '0.875rem',
                '2xl': '1.125rem',
            },
            keyframes: {
                'fade-in': {
                    '0%': { opacity: '0', transform: 'translateY(4px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
            },
            animation: {
                'fade-in': 'fade-in 0.2s ease-out',
            },
        },
    },

    plugins: [forms],
};
