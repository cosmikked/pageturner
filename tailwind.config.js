import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import daisyui from 'daisyui';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                "primary": "#E8470A",
                "primary-content": "#ffffff",
                "secondary": "#1A1A2E",
                "secondary-content": "#ffffff",
                "accent": "#C93D08",
                "accent-content": "#ffffff",
                "neutral": "#444444",
                "neutral-content": "#ffffff",
                "base-100": "#FFFFFF",
                "base-200": "#F5F5F5",
                "base-300": "#EBEBEB",
                "base-content": "#1A1A1A",
                "info": "#2563EB",
                "info-content": "#ffffff",
                "success": "#16A34A",
                "success-content": "#ffffff",
                "warning": "#CA8A04",
                "warning-content": "#1A1A1A",
                "error": "#DC2626",
                "error-content": "#ffffff",
            }
        },
    },

    plugins: [
        forms,
        daisyui,
    ],

    daisyui: {
        themes: [
            {
                pageturner: {
                    "primary": "#E8470A",
                    "primary-content": "#ffffff",
                    "secondary": "#1A1A2E",
                    "secondary-content": "#ffffff",
                    "accent": "#C93D08",
                    "accent-content": "#ffffff",
                    "neutral": "#444444",
                    "neutral-content": "#ffffff",
                    "base-100": "#FFFFFF",
                    "base-200": "#F5F5F5",
                    "base-300": "#EBEBEB",
                    "base-content": "#1A1A1A",
                    "info": "#2563EB",
                    "info-content": "#ffffff",
                    "success": "#16A34A",
                    "success-content": "#ffffff",
                    "warning": "#CA8A04",
                    "warning-content": "#1A1A1A",
                    "error": "#DC2626",
                    "error-content": "#ffffff",
                },
            },
            "light",
        ],
        defaultTheme: "pageturner",
        darkMode: false,
        styled: true,
        base: true,
        utils: true,
    },
};
