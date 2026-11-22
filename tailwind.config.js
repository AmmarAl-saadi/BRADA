import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Brand colours resolve to CSS variables that the admin writes into the layout.
 * Changing a colour in Appearance > Colours therefore updates the whole site
 * instantly, without a rebuild.
 */
const brand = (name) => `var(--c-${name}, var(--c-fallback-${name}))`;

export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                primary: {
                    DEFAULT: brand('primary'),
                    fg: brand('primary-fg'),
                },
                secondary: {
                    DEFAULT: brand('secondary'),
                    fg: brand('secondary-fg'),
                },
                accent: {
                    DEFAULT: brand('accent'),
                    fg: brand('accent-fg'),
                },
                surface: brand('bg'),
                ink: brand('text'),
                muted: brand('muted'),
                line: brand('border'),
                canvas: brand('canvas'),
            },
            fontFamily: {
                heading: ['var(--font-heading)', 'Georgia', 'serif'],
                body: ['var(--font-body)', 'system-ui', 'sans-serif'],
            },
            borderRadius: {
                brand: 'var(--radius)',
            },
            boxShadow: {
                soft: '0 10px 30px -18px rgb(24 24 27 / 0.35)',
                card: '0 1px 2px rgb(24 24 27 / 0.05), 0 12px 32px -24px rgb(24 24 27 / 0.4)',
            },
            spacing: {
                18: '4.5rem',
                22: '5.5rem',
            },
            maxWidth: {
                prose: '68ch',
            },
            screens: {
                xs: '360px',
                ...defaultTheme.screens,
            },
            keyframes: {
                'fade-up': {
                    '0%': { opacity: '0', transform: 'translateY(12px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'fade-in': {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                'pulse-badge': {
                    '0%': { transform: 'scale(0.6)' },
                    '60%': { transform: 'scale(1.15)' },
                    '100%': { transform: 'scale(1)' },
                },
            },
            animation: {
                'fade-up': 'fade-up 0.5s ease-out both',
                'fade-in': 'fade-in 0.4s ease-out both',
                'pulse-badge': 'pulse-badge 0.35s ease-out',
            },
        },
    },
    plugins: [forms],
};
