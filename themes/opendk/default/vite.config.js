import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Build website (tema default). Sumber, konfigurasi, dan hasil build berada di folder tema.
// Hasil build disalin ke public/themes/opendk/default/build-web (lihat skrip build-web di package.json),
// karena aset tema dilayani dari jalur publik tersebut (lihat Theme::getAssetsPath).
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'themes/opendk/default/resources/css/custom.css',
                'themes/opendk/default/resources/css/desa.css',
                'themes/opendk/default/resources/css/slider.css',
                'themes/opendk/default/resources/css/placeholder-loading.css',
                'themes/opendk/default/resources/js/custom.js',
            ],
            refresh: true,
        }),
    ],
    build: {
        outDir: 'themes/opendk/default/public/build-web',
        emptyOutDir: true,
        // custom.css memuat selector tidak valid (`body::-webkit-scrollbar-track :hover`)
        // yang membuat lightningcss gagal. Browser mengabaikan aturan itu, jadi esbuild
        // dipakai agar isi sumber tetap sama.
        cssMinify: 'esbuild',
    },
});
