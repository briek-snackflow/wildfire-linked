import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'

// https://vite.dev/config/
export default defineConfig({
  plugins: [
    vue(),
    vueDevTools(),
  ],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    // Tijdens het ontwikkelen stuurt Vite /api door naar de Laravel-backend.
    // Draait die op een andere poort: BACKEND_URL=http://localhost:8001 pnpm dev
    // De RSS-feeds geeft de backend (RssController). /feeds zelf is een pagina van de frontend,
    // daarom gaan enkel de adressen die eindigen op .xml naar de backend. Een eigen feed heeft
    // daarna nog filters, bv. /feeds/eigen.xml?province=limburg.
    proxy: {
      '/api': process.env.BACKEND_URL ?? 'http://localhost:8000',
      // Content negotiation op /brand/WF000042: een browser (Accept: text/html) krijgt de Vue-pagina,
      // al de rest (Turtle, JSON-LD, curl) gaat naar BrandController in de backend.
      // In productie doet de webserver (bv. nginx) hetzelfde.
      '/brand/': {
        target: process.env.BACKEND_URL ?? 'http://localhost:8000',
        bypass: (request) => (request.headers.accept?.includes('text/html') ? '/index.html' : undefined),
      },
      '^/feeds/.+\\.xml(\\?.*)?$': process.env.BACKEND_URL ?? 'http://localhost:8000',
      // ActivityPub: WebFinger en het account @branden (actor, inbox, outbox) zitten in de backend.
      '/.well-known/webfinger': process.env.BACKEND_URL ?? 'http://localhost:8000',
      '/ap/': process.env.BACKEND_URL ?? 'http://localhost:8000',
    },
  },
  css: {
    preprocessorOptions: {
      scss: {
        // Makes variables, functions and mixins available in every SCSS block
        additionalData: `@use '@/styles/abstracts' as *;\n`,
      },
    },
  },
})
