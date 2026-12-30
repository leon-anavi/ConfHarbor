import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

// CfP and administration modules (Inertia).
export default defineConfig({
    base: './',
    plugins: [
        laravel({ input: ['confharbor/resources/js/app.ts'], publicDirectory: 'public_html', hotFile: 'public_html/hot' }),
        vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
        tailwindcss(),
    ],
});
