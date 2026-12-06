import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

// One shared build for the whole site. Module Blade views are scanned by
// Tailwind through the @source lines in resources/css/app.css.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: ['Modules/**/resources/views/**', 'resources/views/**'],
            // Fonts are downloaded at build time and served from this site:
            // no third-party font requests reach visitors.
            fonts: [
                bunny('Inter', { weights: [400, 500, 600] }),
                bunny('Source Serif 4', { weights: [400, 600], styles: ['normal', 'italic'] }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
