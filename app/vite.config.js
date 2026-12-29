import { cpSync, readFileSync, rmSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

/** Kitob o'quvchisi (pdf.js) uchun shrift va kodlash jadvallari, versiyasi bo'yicha alohida papkada. */
function pdfjsAssets() {
    return {
        name: 'pdfjs-assets',
        buildStart() {
            const from = 'node_modules/pdfjs-dist';
            const { version } = JSON.parse(readFileSync(`${from}/package.json`, 'utf8'));
            rmSync('public/vendor/pdfjs', { recursive: true, force: true });
            for (const dir of ['cmaps', 'standard_fonts', 'wasm', 'iccs']) {
                cpSync(`${from}/${dir}`, `public/vendor/pdfjs/${version}/${dir}`, { recursive: true });
            }
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({ input: ['resources/js/app.ts'], refresh: true }),
        vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
        tailwindcss(),
        pdfjsAssets(),
    ],
    resolve: {
        alias: { '@': fileURLToPath(new URL('./resources/js', import.meta.url)) },
    },
});
