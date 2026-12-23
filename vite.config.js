import fs from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

function mirrorPublicAssetsToDist() {
    let isBuild = false;

    return {
        name: 'mirror-public-assets-to-dist',
        configResolved(config) {
            isBuild = config.command === 'build';
        },
        closeBundle() {
            if (!isBuild) {
                return;
            }

            fs.rmSync('dist', { recursive: true, force: true });
            fs.mkdirSync('dist', { recursive: true });
            for (const entry of ['build', 'favicon.ico', 'robots.txt']) {
                const src = `public/${entry}`;
                if (fs.existsSync(src)) {
                    fs.cpSync(src, `dist/${entry}`, { recursive: true });
                }
            }
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
        mirrorPublicAssetsToDist(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**', '**/dist/**'],
        },
    },
});
