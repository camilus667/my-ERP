import { defineConfig } from 'D:/_ERP/Aureus/core/node_modules/vite/dist/node/index.js';
import vue from 'D:/_ERP/Aureus/core/node_modules/@vitejs/plugin-vue/dist/index.mjs';
import tailwindcss from 'D:/_ERP/Aureus/core/node_modules/@tailwindcss/vite/dist/index.mjs';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

export default defineConfig({
    plugins: [vue(), tailwindcss()],
    resolve: {
        alias: {
            vue: 'D:/_ERP/Aureus/core/node_modules/vue/dist/vue.esm-bundler.js',
        },
    },
    build: {
        outDir: path.resolve(__dirname, 'public/dist'),
        emptyOutDir: true,
        cssCodeSplit: false,
        rollupOptions: {
            input: path.resolve(__dirname, 'resources/js/main.js'),
            output: {
                entryFileNames: 'app.js',
                chunkFileNames: 'chunk-[name].js',
                assetFileNames: (assetInfo) => {
                    if (assetInfo.name && assetInfo.name.endsWith('.css')) {
                        return 'app.css';
                    }
                    return 'asset-[name][extname]';
                },
            },
        },
    },
});
