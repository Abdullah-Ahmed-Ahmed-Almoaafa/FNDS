import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import path from 'path'; // ضروري للتعامل مع مسارات المجلدات

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            // هذا السطر يخبر Vite أن أي مسار يبدأ بـ @ يشير إلى مجلد js
            '@': path.resolve(__dirname, './resources/js'),
        },
    },
});