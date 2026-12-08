import { defineConfig, devices } from '@playwright/test'

/**
 * End-to-end tests: a real browser, the real React app and the real Symfony
 * API with its PostgreSQL test database. The API runs with APP_ENV=test so
 * photo extraction uses a fake instead of calling the Claude API.
 */
export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? 'github' : 'list',
  use: {
    baseURL: 'http://127.0.0.1:5174',
    trace: 'retain-on-failure',
    // Optional: use a browser that is already installed instead of downloading one.
    launchOptions: { executablePath: process.env.PLAYWRIGHT_CHROMIUM_PATH || undefined },
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
  webServer: [
    {
      command: 'APP_ENV=test php -d variables_order=EGPCS -S 127.0.0.1:8001 -t ../backend/public',
      url: 'http://127.0.0.1:8001/api/exams',
      stderr: 'ignore', // the PHP built-in server logs every request
      reuseExistingServer: !process.env.CI,
    },
    {
      command: 'API_URL=http://127.0.0.1:8001 npx vite --port 5174 --strictPort',
      url: 'http://127.0.0.1:5174',
      reuseExistingServer: !process.env.CI,
    },
  ],
})
