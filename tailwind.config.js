import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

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
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50: 'rgb(var(--brand-50) / <alpha-value>)',
                    100: 'rgb(var(--brand-100) / <alpha-value>)',
                    200: 'rgb(var(--brand-200) / <alpha-value>)',
                    300: 'rgb(var(--brand-300) / <alpha-value>)',
                    400: 'rgb(var(--brand-400) / <alpha-value>)',
                    500: 'rgb(var(--brand-500) / <alpha-value>)',
                    600: 'rgb(var(--brand-600) / <alpha-value>)',
                    700: 'rgb(var(--brand-700) / <alpha-value>)',
                    800: 'rgb(var(--brand-800) / <alpha-value>)',
                    900: 'rgb(var(--brand-900) / <alpha-value>)',
                },
                surface: 'rgb(var(--neutral-bg) / <alpha-value>)',
                sidebar: 'rgb(var(--neutral-sidebar) / <alpha-value>)',
                muted: 'rgb(var(--neutral-muted) / <alpha-value>)',
                ink: 'rgb(var(--neutral-text) / <alpha-value>)',
                success: 'rgb(var(--status-success) / <alpha-value>)',
                warning: 'rgb(var(--status-warning) / <alpha-value>)',
                danger: 'rgb(var(--status-danger) / <alpha-value>)',
                info: 'rgb(var(--status-info) / <alpha-value>)',
            },
            borderRadius: {
                control: '0.625rem',
                card: '0.875rem',
            },
            boxShadow: {
                soft: '0 1px 2px 0 rgb(16 24 40 / 0.04), 0 1px 3px 0 rgb(16 24 40 / 0.06)',
                card: '0 1px 3px 0 rgb(16 24 40 / 0.08), 0 8px 24px -12px rgb(16 24 40 / 0.12)',
                pop: '0 12px 32px -12px rgb(16 24 40 / 0.24)',
            },
            fontSize: {
                display: ['2.25rem', { lineHeight: '2.5rem', letterSpacing: '-0.025em', fontWeight: '700' }],
                title: ['1.5rem', { lineHeight: '2rem', letterSpacing: '-0.02em', fontWeight: '700' }],
                section: ['1.125rem', { lineHeight: '1.75rem', fontWeight: '600' }],
            },
            transitionDuration: {
                150: '150ms',
                200: '200ms',
            },
        },
    },

    plugins: [forms],
};
