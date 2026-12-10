import { test, expect } from '@playwright/test'

test('visitor sees the map', async ({ page }) => {
  await page.goto('/')

  await expect(page.getByRole('application', { name: /Kaart van België/ })).toBeVisible()
})
