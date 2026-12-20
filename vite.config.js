import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vuePlugin from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        vuePlugin({
            template: {
                compilerOptions: {
                    isCustomElement: (tag) => tag === 'model-viewer',
                },
            },
        }),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        port: 5177,
    },
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        if (id.includes('@tiptap') || id.includes('prosemirror')) {
                            return 'vendor-editor';
                        }
                        if (id.includes('@google/model-viewer') || id.includes('three')) {
                            return 'vendor-3d';
                        }
                    }
                },
            },
        },
        chunkSizeWarningLimit: 700,
    },
});
