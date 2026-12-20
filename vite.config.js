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
        chunkSizeWarningLimit: 2000,
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        if (id.includes('@fortawesome') || id.includes('fontawesome')) {
                            return 'fontawesome';
                        }
                        if (id.includes('@tiptap') || id.includes('prosemirror')) {
                            return 'editor-vendor';
                        }
                        if (id.includes('@google/model-viewer')) {
                            return 'model-viewer-vendor';
                        }
                        if (id.includes('/three/') || id.includes('\\three\\')) {
                            return 'three-vendor';
                        }
                        if (id.includes('vue') || id.includes('@inertiajs') || id.includes('pinia')) {
                            return 'vue-vendor';
                        }
                        return 'vendor';
                    }
                },
            },
        },
    },
});
