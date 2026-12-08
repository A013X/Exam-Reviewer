import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// In development the React app calls /api on its own origin and Vite
// forwards those requests to Symfony, so there is no CORS to configure.
export default defineConfig({
  plugins: [react()],
  server: {
    host: true,
    port: 5173,
    proxy: {
      '/api': process.env.API_URL ?? 'http://127.0.0.1:8000',
    },
  },
})
