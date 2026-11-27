import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],
    theme: {
        extend: {
            colors: {
                // GCU palette — school red leads, pink/brown are accents.
                star: { DEFAULT: '#A52A2A', 50: '#FBF1F1', 100: '#F5DADA', 200: '#E8B0B0', 600: '#A52A2A', 700: '#8A2222', 800: '#6E1B1B', 900: '#4F1414' },
                pink: { DEFAULT: '#E8A0B0', soft: '#F6DCE2' },
                brown: { DEFAULT: '#6B4423', soft: '#C9AE94', dark: '#4A2F18' },
                // Tonal surfaces, driven by CSS variables in resources/css/app.css (one warm palette from red/maroon/gold).
                milk: 'rgb(var(--rs-milk) / <alpha-value>)',
                card: 'rgb(var(--rs-card) / <alpha-value>)',
                tint: 'rgb(var(--rs-tint) / <alpha-value>)',
                blush: 'rgb(var(--rs-blush) / <alpha-value>)',
                gold: { DEFAULT: '#C4954E', soft: 'rgb(var(--rs-gold-soft) / <alpha-value>)', dark: '#8C6A2F' },
                ink: '#1A1210',
            },
            boxShadow: {
                soft: 'var(--rs-shadow-soft)',
                lift: 'var(--rs-shadow-lift)',
            },
            fontFamily: {
                // Friendly, app-like UI sans (the look of modern social apps) with a native system fallback.
                sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', '"Helvetica Neue"', 'Arial', 'sans-serif', '"Apple Color Emoji"', '"Segoe UI Emoji"'],
                // Headings: the same sans, set heavy and tight.
                display: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],
                // Brand masthead only ("The Red Star" wordmark and hero).
                masthead: ['"Playfair Display"', 'Georgia', ...defaultTheme.fontFamily.serif],
                // Long-form reading: Literata is designed for screen reading.
                serif: ['Literata', '"Iowan Old Style"', '"Palatino Linotype"', 'Georgia', ...defaultTheme.fontFamily.serif],
            },
        },
    },
    plugins: [forms],
};
