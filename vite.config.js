import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Build admin: public/build (manifest: public/build/manifest.json).
// Build website (tema default) terpisah ada di vite.config-web.js.
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/admin-style.css',
                'resources/css/bagan.css',
                'resources/js/admin.js',
                'resources/js/modal-helper.js',
                'resources/js/upload_images.js',
            ],
            refresh: true,
        }),
    ],
});
