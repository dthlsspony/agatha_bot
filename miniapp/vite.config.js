import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

// base '/miniapp/' — приложение раздаётся с пути /miniapp/
export default defineConfig({
  base: '/miniapp/',
  plugins: [vue(), tailwindcss()],
  server: {
    port: 5173,
    proxy: {
      '/api': { target: 'http://localhost:8080', changeOrigin: true },
      '/storage': { target: 'http://localhost:8080', changeOrigin: true },
    },
  },
})
