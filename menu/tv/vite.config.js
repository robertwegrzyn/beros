import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
  base: '/beros/menu/tv/',
  plugins: [vue(), tailwindcss()],
  resolve: {
    alias: {
      '@shared': fileURLToPath(new URL('../shared', import.meta.url)),
    },
  },
  server: {
    proxy: {
      '/beros/menu/api': {
        target: 'https://wegrzyn.online',
        changeOrigin: true,
      },
      '/beros/menu/uploads': {
        target: 'https://wegrzyn.online',
        changeOrigin: true,
      },
    },
  },
})
