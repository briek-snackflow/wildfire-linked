import { describe, it, expect } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import PeriodPicker from '../PeriodPicker.vue'
import type { PeriodPreset } from '@/types/filters'

const last = (calls?: unknown[][]) => calls?.[calls.length - 1]

function mountPicker(period: PeriodPreset = 'all', extra: Record<string, string> = {}) {
  return mount(PeriodPicker, {
    props: { period, year: '', from: '', to: '', ...extra },
    attachTo: document.body,
  })
}

async function open(wrapper: ReturnType<typeof mountPicker>): Promise<HTMLElement> {
  await wrapper.find('button').trigger('click')
  await flushPromises()

  return document.body.querySelector<HTMLElement>('[role="dialog"]')!
}

const button = (panel: HTMLElement, text: string) =>
  [...panel.querySelectorAll<HTMLButtonElement>('button')].find(
    (item) => item.textContent?.trim() === text,
  )

describe('PeriodPicker', () => {
  it('shows the chosen period on the button', () => {
    expect(mountPicker().find('button').text()).toContain('Alle periodes')
    expect(mountPicker('year', { year: '2019' }).find('button').text()).toContain('Jaar 2019')
  })

  it('opens a dialog with presets and a calendar', async () => {
    const wrapper = mountPicker()
    const panel = await open(wrapper)

    expect(button(panel, 'Laatste 30 dagen')).toBeDefined()
    expect(button(panel, 'Vorig jaar')).toBeDefined()
    expect(panel.querySelectorAll('[data-reka-calendar-cell-trigger]').length).toBeGreaterThan(27)
    expect(panel.querySelector('[aria-label="Vorige maand"]')).not.toBeNull()
    expect(panel.querySelector('[aria-label="Vorig jaar"]')).not.toBeNull()
    wrapper.unmount()
  })

  it('chooses a preset', async () => {
    const wrapper = mountPicker()
    const panel = await open(wrapper)

    button(panel, 'Dit jaar')?.click()
    await flushPromises()

    expect(last(wrapper.emitted('update:period'))).toEqual(['thisYear'])
  })

  it('marks the active preset', async () => {
    const panel = await open(mountPicker('last90'))

    expect(button(panel, 'Laatste 90 dagen')?.getAttribute('aria-pressed')).toBe('true')
    expect(button(panel, 'Dit jaar')?.getAttribute('aria-pressed')).toBe('false')
  })

  it('chooses a range of days in the calendar', async () => {
    const wrapper = mountPicker('year', { year: '2025', from: '', to: '' })
    const panel = await open(wrapper)
    const day = (number: string) =>
      [...panel.querySelectorAll<HTMLElement>('[data-reka-calendar-cell-trigger]')].find(
        (cell) => cell.textContent?.trim() === number && !cell.hasAttribute('data-outside-view'),
      )

    day('3')?.click()
    await flushPromises()
    day('9')?.dispatchEvent(new MouseEvent('mouseenter'))
    await flushPromises()
    day('9')?.click()
    await flushPromises()

    expect(last(wrapper.emitted('update:from'))).toEqual(['2025-01-03'])
    expect(last(wrapper.emitted('update:to'))).toEqual(['2025-01-09'])
    expect(last(wrapper.emitted('update:period'))).toEqual(['custom'])
    wrapper.unmount()
  })
})
