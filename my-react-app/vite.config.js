import react from '@vitejs/plugin-react'
import { defineConfig, loadEnv } from 'vite'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  // 127.0.0.1 on purpose: Node may resolve "localhost" to ::1 (IPv6) while XAMPP/Spring listen on IPv4.
  const laravel = env.VITE_LARAVEL_TARGET || 'http://127.0.0.1:8000'
  const spring = env.VITE_SPRING_TARGET || 'http://127.0.0.1:8080'

  const proxy = (target, prefix) => ({
    target,
    changeOrigin: true,
    rewrite: (path) => path.replace(new RegExp(`^${prefix}`), ''),
  })

  return {
    plugins: [react()],
    server: {
      port: 5173,
      // Docker on Windows/macOS does not deliver file-change events from bind mounts: set VITE_USE_POLLING=true there.
      watch: env.VITE_USE_POLLING === 'true' ? { usePolling: true, interval: 300 } : undefined,
      proxy: {
        '/laravel': proxy(laravel, '/laravel'),
        '/spring': proxy(spring, '/spring'),
      },
    },
    test: {
      environment: 'jsdom',
      globals: true,
      setupFiles: './src/test/setup.js',
    },
  }
})
