import { defineConfig } from 'vite';
import { fileURLToPath } from 'node:url';

export default defineConfig({
    build: {
        outDir: 'public',
        emptyOutDir: false,
        copyPublicDir: false,
        sourcemap: false,
        minify: 'esbuild',
        lib: {
            entry: fileURLToPath(new URL('./resources/widget/widget.js', import.meta.url)),
            name: 'HelpKiwiWidget',
            formats: ['iife'],
            fileName: () => 'widget.js',
        },
        rollupOptions: {
            output: {
                extend: true,
            },
        },
    },
});
