import { fileURLToPath, URL } from 'node:url'
import { writeFileSync, mkdirSync } from 'node:fs'
import { resolve } from 'node:path'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

function computeAppVersion() {
  if (process.env.APP_VERSION && process.env.APP_VERSION.trim() !== '') {
    return process.env.APP_VERSION.trim()
  }
  const now = new Date()
  const pad = (n) => String(n).padStart(2, '0')
  return `v${now.getUTCFullYear()}${pad(now.getUTCMonth() + 1)}${pad(now.getUTCDate())}-${pad(now.getUTCHours())}${pad(now.getUTCMinutes())}`
}

const appVersion = computeAppVersion()

function emitVersionJsonPlugin(version) {
  return {
    name: 'emit-tv-version-json',
    closeBundle() {
      const outDir = resolve(fileURLToPath(new URL('./dist', import.meta.url)))
      mkdirSync(outDir, { recursive: true })
      writeFileSync(
        resolve(outDir, 'version.json'),
        JSON.stringify({ version, built_at: new Date().toISOString() }, null, 2) + '\n',
        'utf-8'
      )
    },
  }
}

export default defineConfig({
  base: '/beros/menu/tv/',
  define: {
    __APP_VERSION__: JSON.stringify(appVersion),
  },
  plugins: [vue(), emitVersionJsonPlugin(appVersion)],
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
