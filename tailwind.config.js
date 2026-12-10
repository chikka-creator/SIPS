import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Enums/*.php',
    ],

    theme: {
        extend: {
            colors: {
                canvas: '#F2F3F0',
                surface: '#FFFFFF',
                ink: '#1D2528',
                muted: '#5B666B',
                line: '#D9DDD8',
                brand: {
                    DEFAULT: '#1F5A4B',
                    hover: '#184A3D',
                    tint: '#E4EEEA',
                },
            },
            fontFamily: {
                sans: ['"Public Sans"', 'system-ui', 'sans-serif'],
                letter: ['"Times New Roman"', 'Tinos', 'serif'],
                // Auth/layout Breeze lama mengacu fontFamily.sans; pertahankan defaultTheme di sana.
                _breeze: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                sm: '4px',
                DEFAULT: '6px',
            },
            boxShadow: {
                dropdown: '0 8px 24px rgba(29, 37, 40, 0.12)',
            },
            maxWidth: {
                shell: '1200px',
                letterform: '720px',
            },
        },
    },

    plugins: [forms],
};
