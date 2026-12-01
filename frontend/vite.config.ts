/// <reference types="vitest/config" />
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    // The browser asks the front for /api; Vite passes it on to nginx, so no CORS is needed.
    proxy: {
      '/api': 'http://nginx',
    },
  },
  // npm test: the *.test.ts files next to the code. npm run coverage: also which code they run, as a summary and as
  // coverage/index.html; every source file counts, also one that no test opens (main.tsx only starts the app).
  test: {
    coverage: {
      provider: 'v8',
      include: ['src/**/*.{ts,tsx}'],
      exclude: ['src/**/*.test.ts', 'src/main.tsx'],
      reporter: ['text-summary', 'html'],
    },
  },
})
