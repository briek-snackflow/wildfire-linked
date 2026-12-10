import AxeBuilder from '@axe-core/playwright'
import { test, expect } from '@playwright/test'

const WCAG_AA = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']

for (const path of ['/', '/bestaat-niet']) {
  test(`${path} has no WCAG AA violations`, async ({ page }) => {
    await page.goto(path)

    const { violations } = await new AxeBuilder({ page }).withTags(WCAG_AA).analyze()

    expect(violations).toEqual([])
  })
}

test('the skip link is the first stop and jumps to the map', async ({ page }) => {
  await page.goto('/')

  await page.keyboard.press('Tab')
  await expect(page.getByRole('link', { name: 'Naar de kaart' })).toBeFocused()

  await page.keyboard.press('Enter')
  await expect(page.getByRole('application', { name: /Kaart van België/ })).toBeFocused()
})
