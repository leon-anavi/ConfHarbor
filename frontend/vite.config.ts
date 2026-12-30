import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

// Default public website. It only talks to the HTTP API.
export default defineConfig({
    root: fileURLToPath(new URL('.', import.meta.url)),
    base: './',
    plugins: [vue(), tailwindcss()],
    build: {
        outDir: fileURLToPath(new URL('../public_html', import.meta.url)),
        assetsDir: 'site-assets',
        emptyOutDir: false,
    },
});
