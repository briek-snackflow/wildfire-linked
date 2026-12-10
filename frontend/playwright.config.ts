import process from 'node:process'
import { defineConfig, devices } from '@playwright/test'

const isCi = Boolean(process.env.CI)
const externalBaseUrl = process.env.E2E_BASE_URL
const localPort = isCi ? 4173 : 5173

export default defineConfig({
  testDir: './e2e',
  timeout: 30_000,
  expect: {
    timeout: 5_000,
  },
  forbidOnly: isCi,
  retries: isCi ? 1 : 0,
  workers: isCi ? 1 : undefined,
  reporter: isCi
    ? [['list'], ['junit', { outputFile: 'reports/e2e-junit.xml' }], ['html', { open: 'never' }]]
    : 'html',
  use: {
    baseURL: externalBaseUrl ?? `http://localhost:${localPort}`,
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
  ],
  webServer: externalBaseUrl
    ? undefined
    : {
        command: isCi ? 'pnpm preview' : 'pnpm dev',
        port: localPort,
        reuseExistingServer: !isCi,
      },
})
