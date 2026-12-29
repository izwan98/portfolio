import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/portfolio.css',
                'resources/js/portfolio.js',
                'resources/css/triple-t.css',
                'resources/js/triple-t/main.js',
                'resources/css/api-detective.css',
                'resources/js/api-detective/main.js',
                'resources/css/mlbb-draft.css',
                'resources/js/mlbb-draft/main.js',
                'resources/js/capri/cameo.js',
                'resources/css/kod-rahsia.css',
                'resources/js/kod-rahsia/main.js',
                'resources/css/house-ledger.css',
                'resources/js/house-ledger/main.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    build: {
        // three.js (lazy-loaded the first time Capri shows up) is ~550 kB on its own.
        chunkSizeWarningLimit: 800,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
