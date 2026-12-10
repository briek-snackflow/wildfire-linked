import { describe, it, expect, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import LanguageSwitcher from '../LanguageSwitcher.vue'
import { useLocaleStore } from '@/stores/locale'

async function mountOpen() {
  const wrapper = mount(LanguageSwitcher, { attachTo: document.body })

  await wrapper.find('.language_toggle').trigger('keydown', { key: 'Enter' })
  await flushPromises()

  return wrapper
}

const items = () => [...document.body.querySelectorAll<HTMLElement>('[role="menuitemradio"]')]

describe('LanguageSwitcher', () => {
  it('starts in Dutch and offers all four languages', async () => {
    const wrapper = await mountOpen()

    expect(wrapper.find('.language_toggle').text()).toContain('NL')
    expect(wrapper.find('.language_toggle').attributes('aria-haspopup')).toBe('menu')
    expect(items().map((item) => item.getAttribute('lang'))).toEqual(['nl', 'fr', 'en', 'de'])
    expect(items()[0]?.getAttribute('aria-checked')).toBe('true')
  })

  it('remembers the chosen language and closes the menu', async () => {
    const wrapper = await mountOpen()

    items()[3]?.click()
    await flushPromises()

    expect(useLocaleStore().locale).toBe('de')
    expect(wrapper.find('.language_toggle').text()).toContain('DE')
    expect(wrapper.find('.language_toggle').attributes('aria-expanded')).toBe('false')
  })

  it('closes with the Escape key and gives the focus back to the button', async () => {
    const wrapper = await mountOpen()

    document.activeElement?.dispatchEvent(
      new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }),
    )
    await flushPromises()

    expect(wrapper.find('.language_toggle').attributes('aria-expanded')).toBe('false')
    await vi.waitFor(() =>
      expect(document.activeElement).toBe(wrapper.find('.language_toggle').element),
    )
  })
})
