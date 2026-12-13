import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
  base: '/beros/menu/edytor/',
  plugins: [vue(), tailwindcss()],
  server: {
    port: 5173,
    proxy: {
      '/beros/menu/api': {
        target: 'https://wegrzyn.online',
        changeOrigin: true,
      },
    },
  },
})
