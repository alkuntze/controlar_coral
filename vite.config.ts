import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            ssr: 'resources/js/ssr.tsx',
            refresh: true,
        }),
        react({
            babel: {
                plugins: ['babel-plugin-react-compiler'],
            },
        }),
        tailwindcss(),
        // No build do Docker as rotas já vêm geradas pela etapa do PHP (a imagem do Node não tem PHP).
        ...(process.env.WAYFINDER_PRONTO
            ? []
            : [wayfinder({ formVariants: true })]),
    ],
    esbuild: {
        jsx: 'automatic',
    },
    // O Vite roda dentro do container web; a porta 5173 é publicada no docker-compose.
    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        hmr: { host: 'localhost' },
        cors: { origin: 'http://localhost:8090' },
    },
});
