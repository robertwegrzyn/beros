import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
  base: '/beros/menu/tv/',
  plugins: [vue(), tailwindcss()],
  server: {
    proxy: {
      '/beros/menu/api': {
        target: 'https://wegrzyn.online',
        changeOrigin: true,
      },
    },
  },
})
