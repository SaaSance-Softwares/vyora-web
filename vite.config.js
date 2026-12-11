import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react-swc';

export default defineConfig(({ isSsrBuild }) => ({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.jsx'],
            ssr: 'resources/js/ssr.jsx',
            refresh: true,
        }),
        tailwindcss(),
        react(),
    ],
    build: {
        target: 'es2017',
        ...(isSsrBuild
            ? {}
            : {
                  rollupOptions: {
                      output: {
                          manualChunks(id) {
                              if (id.includes('node_modules/recharts') || id.includes('node_modules/d3-')) {
                                  return 'vendor-charts';
                              }
                              if (id.includes('node_modules/swiper')) {
                                  return 'vendor-swiper';
                              }
                              if (id.includes('node_modules/framer-motion')) {
                                  return 'vendor-motion';
                              }
                              if (id.includes('node_modules/html5-qrcode') || id.includes('node_modules/@zxing')) {
                                  return 'vendor-scanner';
                              }
                          },
                      },
                  },
              }),
    },
    server: {
        host: '0.0.0.0',
        port: 5173,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
}));
