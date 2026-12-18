import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/admin.css',
                'resources/js/app.js',
                'resources/js/reveal.js',
                'resources/js/public-navigation.js',
                'resources/js/admin.js',
                'resources/js/admin-shell.js',
                'resources/js/course-editor.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
