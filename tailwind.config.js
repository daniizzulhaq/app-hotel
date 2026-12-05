import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        // Kelas warna status ada di Enum PHP.
        './app/Enums/**/*.php',
        './app/Support/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Roboto', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50: '#E8F8FB',
                    100: '#C7EEF4',
                    200: '#96DFEA',
                    300: '#5ECCDD',
                    400: '#2BB8CE',
                    500: '#0AA5BE',
                    600: '#08879C',
                    700: '#0B6C7D',
                    800: '#0F5866',
                    900: '#114955',
                },
            },
            minHeight: {
                touch: '44px',
            },
        },
    },

    plugins: [forms],
};
