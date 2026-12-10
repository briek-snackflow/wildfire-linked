import { test, expect } from '@playwright/test'

test('backend is reachable through the web server and healthy', async ({ request }) => {
  const response = await request.get('/up')

  expect(response.status()).toBe(200)
})

test('web server sends security headers', async ({ request }) => {
  const response = await request.get('/')
  const headers = response.headers()

  expect(headers['x-content-type-options']).toBe('nosniff')
  expect(headers['x-frame-options']).toBe('DENY')
  expect(headers['referrer-policy']).toBe('strict-origin-when-cross-origin')
})
